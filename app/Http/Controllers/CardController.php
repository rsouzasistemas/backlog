<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveCardRequest;
use App\Http\Requests\StoreCardRequest;
use App\Http\Requests\UpdateCardRequest;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function show(Request $request, Card $card): Response
    {
        $board = $card->column->board;
        $this->authorizeBoard($request, $board);

        $card->load([
            'activities' => fn ($query) => $query->with('user:id,name')->limit(50),
            'column:id,name,board_id',
        ]);

        return Inertia::render('boards/Show', [
            'board' => $this->boardPayload($board->fresh([
                'columns' => fn ($query) => $query->orderBy('position')->with([
                    'activeCards' => fn ($cards) => $cards->orderBy('position'),
                ]),
            ])),
            'selectedCard' => [
                'id' => $card->id,
                'title' => $card->title,
                'description' => $card->description,
                'position' => $card->position,
                'board_column_id' => $card->board_column_id,
                'column_name' => $card->column->name,
                'archived_at' => $card->archived_at?->toIso8601String(),
                'created_at' => $card->created_at?->toIso8601String(),
                'updated_at' => $card->updated_at?->toIso8601String(),
                'activities' => $card->activities->map(fn ($activity) => [
                    'id' => $activity->id,
                    'action' => $activity->action,
                    'properties' => $activity->properties,
                    'created_at' => $activity->created_at?->toIso8601String(),
                    'user' => [
                        'id' => $activity->user->id,
                        'name' => $activity->user->name,
                    ],
                ]),
            ],
        ]);
    }

    public function store(StoreCardRequest $request, BoardColumn $column, ActivityLogger $logger): RedirectResponse
    {
        $board = $column->board;
        $this->authorizeBoard($request, $board);

        $maxPosition = $column->cards()->whereNull('archived_at')->max('position');
        $position = $maxPosition === null ? 0 : ((int) $maxPosition + 1);

        $card = $column->cards()->create([
            ...$request->validated(),
            'position' => $position,
        ]);

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'card.created',
            properties: [
                'title' => $card->title,
                'column_id' => $column->id,
                'column_name' => $column->name,
            ],
            card: $card,
        );

        return back();
    }

    public function update(UpdateCardRequest $request, Card $card, ActivityLogger $logger): RedirectResponse
    {
        $board = $card->column->board;
        $this->authorizeBoard($request, $board);

        $before = $card->only(['title', 'description']);
        $card->update($request->validated());

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'card.updated',
            properties: [
                'title' => $card->title,
                'before' => $before,
                'after' => $card->only(['title', 'description']),
            ],
            card: $card,
        );

        return back();
    }

    public function move(MoveCardRequest $request, Card $card, ActivityLogger $logger): RedirectResponse
    {
        $board = $card->column->board;
        $this->authorizeBoard($request, $board);

        $fromColumnId = $card->board_column_id;
        $fromPosition = $card->position;
        $toColumnId = (int) $request->validated('board_column_id');
        $toPosition = (int) $request->validated('position');

        DB::transaction(function () use ($card, $fromColumnId, $toColumnId, $toPosition): void {
            if ($fromColumnId === $toColumnId) {
                $this->reorderWithinColumn($card, $toPosition);
            } else {
                $this->moveToColumn($card, $toColumnId, $toPosition);
            }
        });

        $card->refresh()->load('column');

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'card.moved',
            properties: [
                'title' => $card->title,
                'from_column_id' => $fromColumnId,
                'to_column_id' => $toColumnId,
                'from_position' => $fromPosition,
                'to_position' => $card->position,
                'from_column_name' => BoardColumn::query()->find($fromColumnId)?->name,
                'to_column_name' => $card->column->name,
            ],
            card: $card,
        );

        return back();
    }

    public function archive(Request $request, Card $card, ActivityLogger $logger): RedirectResponse
    {
        $board = $card->column->board;
        $this->authorizeBoard($request, $board);

        if ($card->isArchived()) {
            return back();
        }

        $card->update(['archived_at' => now()]);

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'card.archived',
            properties: [
                'title' => $card->title,
                'column_id' => $card->board_column_id,
            ],
            card: $card,
        );

        return redirect()->route('boards.show', $board);
    }

    public function destroy(Request $request, Card $card, ActivityLogger $logger): RedirectResponse
    {
        $board = $card->column->board;
        $this->authorizeBoard($request, $board);

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'card.deleted',
            properties: [
                'title' => $card->title,
                'column_id' => $card->board_column_id,
            ],
            card: $card,
        );

        $card->delete();

        return redirect()->route('boards.show', $board);
    }

    private function reorderWithinColumn(Card $card, int $toPosition): void
    {
        $columnId = $card->board_column_id;
        $fromPosition = $card->position;

        if ($fromPosition === $toPosition) {
            return;
        }

        if ($fromPosition < $toPosition) {
            Card::query()
                ->where('board_column_id', $columnId)
                ->whereNull('archived_at')
                ->whereBetween('position', [$fromPosition + 1, $toPosition])
                ->decrement('position');
        } else {
            Card::query()
                ->where('board_column_id', $columnId)
                ->whereNull('archived_at')
                ->whereBetween('position', [$toPosition, $fromPosition - 1])
                ->increment('position');
        }

        $card->update(['position' => $toPosition]);
    }

    private function moveToColumn(Card $card, int $toColumnId, int $toPosition): void
    {
        $fromColumnId = $card->board_column_id;
        $fromPosition = $card->position;

        Card::query()
            ->where('board_column_id', $fromColumnId)
            ->whereNull('archived_at')
            ->where('position', '>', $fromPosition)
            ->decrement('position');

        Card::query()
            ->where('board_column_id', $toColumnId)
            ->whereNull('archived_at')
            ->where('position', '>=', $toPosition)
            ->increment('position');

        $card->update([
            'board_column_id' => $toColumnId,
            'position' => $toPosition,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function boardPayload(Board $board): array
    {
        return [
            'id' => $board->id,
            'name' => $board->name,
            'description' => $board->description,
            'columns' => $board->columns->map(fn ($column) => [
                'id' => $column->id,
                'name' => $column->name,
                'position' => $column->position,
                'cards' => $column->activeCards->map(fn ($card) => [
                    'id' => $card->id,
                    'title' => $card->title,
                    'description' => $card->description,
                    'position' => $card->position,
                    'board_column_id' => $card->board_column_id,
                    'archived_at' => $card->archived_at?->toIso8601String(),
                    'created_at' => $card->created_at?->toIso8601String(),
                    'updated_at' => $card->updated_at?->toIso8601String(),
                ]),
            ]),
        ];
    }

    private function authorizeBoard(Request $request, Board $board): void
    {
        abort_unless($board->user_id === $request->user()->id, 403);
    }
}
