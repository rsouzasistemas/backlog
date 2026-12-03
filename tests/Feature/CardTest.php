<?php

use App\Models\Activity;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\User;

function boardWithColumns(User $user): Board
{
    $board = Board::factory()->for($user)->create();
    $board->createDefaultColumns();

    return $board->fresh('columns');
}

test('user can create a card and activity is logged', function () {
    $user = User::factory()->create();
    $board = boardWithColumns($user);
    $column = $board->columns->first();

    $this->actingAs($user)
        ->post(route('cards.store', $column), [
            'title' => 'Minha tarefa',
            'description' => 'Detalhes',
        ])
        ->assertRedirect();

    $card = Card::query()->where('title', 'Minha tarefa')->first();

    expect($card)->not->toBeNull()
        ->and($card->board_column_id)->toBe($column->id)
        ->and($card->position)->toBe(0);

    expect(Activity::query()->where([
        'card_id' => $card->id,
        'action' => 'card.created',
        'user_id' => $user->id,
    ])->exists())->toBeTrue();
});

test('user can move a card between columns and activity is logged', function () {
    $user = User::factory()->create();
    $board = boardWithColumns($user);
    $from = $board->columns->firstWhere('name', 'Backlog');
    $to = $board->columns->firstWhere('name', 'Doing');

    $card = Card::factory()->create([
        'board_column_id' => $from->id,
        'title' => 'Mover-me',
        'position' => 0,
    ]);

    $this->actingAs($user)
        ->patch(route('cards.move', $card), [
            'board_column_id' => $to->id,
            'position' => 0,
        ])
        ->assertRedirect();

    expect($card->fresh()->board_column_id)->toBe($to->id);

    $activity = Activity::query()
        ->where('card_id', $card->id)
        ->where('action', 'card.moved')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->properties['from_column_id'])->toBe($from->id)
        ->and($activity->properties['to_column_id'])->toBe($to->id);
});

test('user can update a card and activity is logged', function () {
    $user = User::factory()->create();
    $board = boardWithColumns($user);
    $card = Card::factory()->create([
        'board_column_id' => $board->columns->first()->id,
        'title' => 'Antes',
    ]);

    $this->actingAs($user)
        ->patch(route('cards.update', $card), [
            'title' => 'Depois',
            'description' => 'Nova desc',
        ])
        ->assertRedirect();

    expect($card->fresh()->title)->toBe('Depois');

    expect(Activity::query()->where([
        'card_id' => $card->id,
        'action' => 'card.updated',
    ])->exists())->toBeTrue();
});

test('user can archive a card and activity is logged', function () {
    $user = User::factory()->create();
    $board = boardWithColumns($user);
    $card = Card::factory()->create([
        'board_column_id' => $board->columns->first()->id,
    ]);

    $this->actingAs($user)
        ->post(route('cards.archive', $card))
        ->assertRedirect(route('boards.show', $board));

    expect($card->fresh()->archived_at)->not->toBeNull();

    expect(Activity::query()->where([
        'card_id' => $card->id,
        'action' => 'card.archived',
    ])->exists())->toBeTrue();
});

test('user can delete a card and activity is logged', function () {
    $user = User::factory()->create();
    $board = boardWithColumns($user);
    $card = Card::factory()->create([
        'board_column_id' => $board->columns->first()->id,
        'title' => 'Apagar',
    ]);

    $this->actingAs($user)
        ->delete(route('cards.destroy', $card))
        ->assertRedirect(route('boards.show', $board));

    expect(Card::query()->find($card->id))->toBeNull()
        ->and(Card::withTrashed()->find($card->id))->not->toBeNull();

    expect(Activity::query()->where([
        'card_id' => $card->id,
        'action' => 'card.deleted',
    ])->exists())->toBeTrue();
});

test('user cannot mutate cards on another users board', function () {
    $user = User::factory()->create();
    $column = BoardColumn::factory()->create();
    $card = Card::factory()->for($column, 'column')->create();

    $this->actingAs($user)
        ->post(route('cards.store', $column), ['title' => 'Hack'])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('cards.move', $card), [
            'board_column_id' => $column->id,
            'position' => 1,
        ])
        ->assertForbidden();
});

test('card show returns selected card with activities', function () {
    $user = User::factory()->create();
    $board = boardWithColumns($user);
    $card = Card::factory()->create([
        'board_column_id' => $board->columns->first()->id,
        'title' => 'Detalhe',
    ]);

    Activity::query()->create([
        'board_id' => $board->id,
        'card_id' => $card->id,
        'user_id' => $user->id,
        'action' => 'card.created',
        'properties' => ['title' => 'Detalhe'],
        'created_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('cards.show', $card))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('boards/Show')
            ->where('selectedCard.title', 'Detalhe')
            ->has('selectedCard.activities', 1));
});
