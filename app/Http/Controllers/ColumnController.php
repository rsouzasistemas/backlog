<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyColumnRequest;
use App\Http\Requests\StoreColumnRequest;
use App\Http\Requests\UpdateColumnRequest;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ColumnController extends Controller
{
    public function store(StoreColumnRequest $request, Board $board, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeBoard($request, $board);

        $maxPosition = $board->columns()->max('position');
        $position = $maxPosition === null ? 0 : ((int) $maxPosition + 1);

        $column = $board->columns()->create([
            ...$request->validated(),
            'position' => $position,
        ]);

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'column.created',
            properties: [
                'column_id' => $column->id,
                'name' => $column->name,
            ],
        );

        return back();
    }

    public function update(UpdateColumnRequest $request, BoardColumn $column, ActivityLogger $logger): RedirectResponse
    {
        $board = $column->board;
        $this->authorizeBoard($request, $board);

        $before = $column->only(['name', 'position']);
        $column->update($request->validated());

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'column.updated',
            properties: [
                'column_id' => $column->id,
                'before' => $before,
                'after' => $column->only(['name', 'position']),
            ],
        );

        return back();
    }

    public function destroy(DestroyColumnRequest $request, BoardColumn $column, ActivityLogger $logger): RedirectResponse
    {
        $board = $column->board;
        $this->authorizeBoard($request, $board);

        $remainingColumns = $board->columns()->whereKeyNot($column->id)->count();

        if ($remainingColumns === 0) {
            throw ValidationException::withMessages([
                'column' => 'O board precisa ter pelo menos uma coluna.',
            ]);
        }

        $cardCount = $column->cards()->count();
        $moveToColumnId = $request->validated('move_to_column_id');

        if ($cardCount > 0 && $moveToColumnId === null) {
            throw ValidationException::withMessages([
                'move_to_column_id' => 'Selecione uma coluna para receber os cards.',
            ]);
        }

        $target = null;

        if ($moveToColumnId !== null) {
            $target = BoardColumn::query()
                ->where('board_id', $board->id)
                ->whereKey($moveToColumnId)
                ->firstOrFail();
        }

        DB::transaction(function () use ($column, $target, $cardCount): void {
            if ($cardCount > 0 && $target !== null) {
                $this->moveCardsToColumn($column, $target);
            }

            $column->delete();
        });

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'column.deleted',
            properties: [
                'column_id' => $column->id,
                'name' => $column->name,
                'moved_cards' => $cardCount,
                'move_to_column_id' => $target?->id,
                'move_to_column_name' => $target?->name,
            ],
        );

        return back();
    }

    private function moveCardsToColumn(BoardColumn $from, BoardColumn $to): void
    {
        $maxPosition = $to->cards()->max('position');
        $nextPosition = $maxPosition === null ? 0 : ((int) $maxPosition + 1);

        $from->cards()
            ->orderBy('position')
            ->get()
            ->each(function (Card $card) use ($to, &$nextPosition): void {
                $card->update([
                    'board_column_id' => $to->id,
                    'position' => $nextPosition,
                ]);
                $nextPosition++;
            });
    }

    private function authorizeBoard(Request $request, Board $board): void
    {
        abort_unless($board->user_id === $request->user()->id, 403);
    }
}
