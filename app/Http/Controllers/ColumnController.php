<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreColumnRequest;
use App\Http\Requests\UpdateColumnRequest;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    public function destroy(Request $request, BoardColumn $column, ActivityLogger $logger): RedirectResponse
    {
        $board = $column->board;
        $this->authorizeBoard($request, $board);

        if ($column->cards()->exists()) {
            return back()->withErrors([
                'column' => 'Não é possível apagar uma coluna que ainda tem cards.',
            ]);
        }

        $logger->log(
            board: $board,
            user: $request->user(),
            action: 'column.deleted',
            properties: [
                'column_id' => $column->id,
                'name' => $column->name,
            ],
        );

        $column->delete();

        return back();
    }

    private function authorizeBoard(Request $request, Board $board): void
    {
        abort_unless($board->user_id === $request->user()->id, 403);
    }
}
