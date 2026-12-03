<?php

use App\Models\Activity;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\User;

function boardForColumns(User $user): Board
{
    $board = Board::factory()->for($user)->create();
    $board->createDefaultColumns();

    return $board->fresh('columns');
}

test('user can rename a column and activity is logged', function () {
    $user = User::factory()->create();
    $board = boardForColumns($user);
    $column = $board->columns->first();

    $this->actingAs($user)
        ->patch(route('columns.update', $column), [
            'name' => 'Ideias',
        ])
        ->assertRedirect();

    expect($column->fresh()->name)->toBe('Ideias');

    expect(Activity::query()->where([
        'board_id' => $board->id,
        'action' => 'column.updated',
    ])->exists())->toBeTrue();
});

test('user can soft delete an empty column', function () {
    $user = User::factory()->create();
    $board = boardForColumns($user);
    $column = $board->columns->firstWhere('name', 'Review');

    $this->actingAs($user)
        ->delete(route('columns.destroy', $column))
        ->assertRedirect();

    expect(BoardColumn::query()->find($column->id))->toBeNull()
        ->and(BoardColumn::withTrashed()->find($column->id)?->trashed())->toBeTrue();

    expect(Activity::query()->where([
        'board_id' => $board->id,
        'action' => 'column.deleted',
    ])->exists())->toBeTrue();
});

test('deleting a column with cards requires a target column and moves them', function () {
    $user = User::factory()->create();
    $board = boardForColumns($user);
    $from = $board->columns->firstWhere('name', 'Doing');
    $to = $board->columns->firstWhere('name', 'Backlog');

    $card = Card::factory()->create([
        'board_column_id' => $from->id,
        'title' => 'Mover na exclusão',
        'position' => 0,
    ]);

    $this->actingAs($user)
        ->delete(route('columns.destroy', $from), [
            'move_to_column_id' => $to->id,
        ])
        ->assertRedirect();

    expect($card->fresh()->board_column_id)->toBe($to->id)
        ->and(BoardColumn::withTrashed()->find($from->id)?->trashed())->toBeTrue();
});

test('deleting a non-empty column without target fails', function () {
    $user = User::factory()->create();
    $board = boardForColumns($user);
    $from = $board->columns->firstWhere('name', 'Doing');

    Card::factory()->create([
        'board_column_id' => $from->id,
    ]);

    $this->actingAs($user)
        ->from(route('boards.show', $board))
        ->delete(route('columns.destroy', $from))
        ->assertRedirect(route('boards.show', $board))
        ->assertSessionHasErrors('move_to_column_id');
});

test('user cannot delete the last remaining column', function () {
    $user = User::factory()->create();
    $board = Board::factory()->for($user)->create();
    $column = BoardColumn::factory()->for($board)->create([
        'name' => 'Única',
        'position' => 0,
    ]);

    $this->actingAs($user)
        ->from(route('boards.show', $board))
        ->delete(route('columns.destroy', $column))
        ->assertRedirect(route('boards.show', $board))
        ->assertSessionHasErrors('column');
});
