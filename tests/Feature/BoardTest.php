<?php

use App\Models\Activity;
use App\Models\Board;
use App\Models\User;

test('guests are redirected from boards', function () {
    $this->get(route('boards.index'))->assertRedirect(route('login'));
});

test('authenticated users can view their boards', function () {
    $user = User::factory()->create();
    $board = Board::factory()->for($user)->create(['name' => 'Produto']);

    $this->actingAs($user)
        ->get(route('boards.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('boards/Index')
            ->has('boards', 1)
            ->where('boards.0.name', 'Produto'));
});

test('users cannot see boards from other users', function () {
    $user = User::factory()->create();
    Board::factory()->create(['name' => 'Privado']);

    $this->actingAs($user)
        ->get(route('boards.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('boards', 0));
});

test('creating a board seeds default columns and logs activity', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('boards.store'), [
            'name' => 'Novo board',
            'description' => 'Desc',
        ])
        ->assertRedirect();

    $board = Board::query()->where('name', 'Novo board')->first();

    expect($board)->not->toBeNull()
        ->and($board->user_id)->toBe($user->id)
        ->and($board->columns()->count())->toBe(4)
        ->and($board->columns()->pluck('name')->all())->toBe([
            'Backlog',
            'Doing',
            'Review',
            'Done',
        ]);

    expect(Activity::query()->where('board_id', $board->id)->where('action', 'board.created')->exists())->toBeTrue();
});

test('users cannot view another users board', function () {
    $user = User::factory()->create();
    $board = Board::factory()->create();

    $this->actingAs($user)
        ->get(route('boards.show', $board))
        ->assertForbidden();
});

test('dashboard redirects to boards', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect('/boards');
});

test('users can update their board name and description', function () {
    $user = User::factory()->create();
    $board = Board::factory()->for($user)->create([
        'name' => 'Antigo',
        'description' => 'Desc antiga',
    ]);

    $this->actingAs($user)
        ->patch(route('boards.update', $board), [
            'name' => 'Atualizado',
            'description' => 'Nova descrição',
        ])
        ->assertRedirect();

    expect($board->fresh())
        ->name->toBe('Atualizado')
        ->description->toBe('Nova descrição');

    expect(Activity::query()->where('board_id', $board->id)->where('action', 'board.updated')->exists())->toBeTrue();
});

test('users cannot update another users board', function () {
    $user = User::factory()->create();
    $board = Board::factory()->create(['name' => 'Privado']);

    $this->actingAs($user)
        ->patch(route('boards.update', $board), [
            'name' => 'Hack',
            'description' => null,
        ])
        ->assertForbidden();
});
