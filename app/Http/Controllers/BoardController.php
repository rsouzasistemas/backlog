<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBoardRequest;
use App\Http\Requests\UpdateBoardRequest;
use App\Models\Board;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    public function index(Request $request): Response
    {
        $boards = $request->user()
            ->boards()
            ->withCount(['columns', 'cards'])
            ->latest()
            ->get()
            ->map(fn (Board $board) => [
                'id' => $board->id,
                'name' => $board->name,
                'description' => $board->description,
                'columns_count' => $board->columns_count,
                'cards_count' => $board->cards_count,
                'created_at' => $board->created_at?->toIso8601String(),
                'updated_at' => $board->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('boards/Index', [
            'boards' => $boards,
        ]);
    }

    public function store(StoreBoardRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $board = $request->user()->boards()->create($request->validated());
        $board->createDefaultColumns();

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'board.created',
            properties: ['name' => $board->name],
        );

        return redirect()->route('boards.show', $board);
    }

    public function show(Request $request, Board $board): Response
    {
        $this->authorizeBoard($request, $board);

        $board->load([
            'columns' => fn ($query) => $query->orderBy('position')->with([
                'activeCards' => fn ($cards) => $cards->orderBy('position'),
            ]),
        ]);

        return Inertia::render('boards/Show', [
            'board' => [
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
            ],
            'selectedCard' => null,
        ]);
    }

    public function update(UpdateBoardRequest $request, Board $board, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeBoard($request, $board);

        $before = $board->only(['name', 'description']);
        $board->update($request->validated());

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'board.updated',
            properties: [
                'before' => $before,
                'after' => $board->only(['name', 'description']),
            ],
        );

        return back();
    }

    public function destroy(Request $request, Board $board, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeBoard($request, $board);

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'board.deleted',
            properties: ['name' => $board->name],
        );

        $board->delete();

        return redirect()->route('boards.index');
    }

    private function authorizeBoard(Request $request, Board $board): void
    {
        abort_unless($board->user_id === $request->user()->id, 403);
    }
}
