<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\Card;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Seeder;

class BoardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $board = Board::query()->create([
            'user_id' => $user->id,
            'name' => 'Meu backlog',
            'description' => 'Quadro de exemplo para começar.',
        ]);

        $board->createDefaultColumns();

        $logger = app(ActivityLogger::class);
        $backlog = $board->columns()->where('name', 'Backlog')->firstOrFail();
        $doing = $board->columns()->where('name', 'Doing')->firstOrFail();

        $cards = [
            [$backlog, 'Definir escopo do MVP', 'Listar o mínimo para o quadro existir.'],
            [$backlog, 'Modelar activity log', 'Registrar create/update/move/archive/delete.'],
            [$doing, 'Montar board Kanban', 'Colunas, cards e drag-and-drop.'],
        ];

        foreach ($cards as $index => [$column, $title, $description]) {
            $card = Card::query()->create([
                'board_column_id' => $column->id,
                'title' => $title,
                'description' => $description,
                'position' => $index,
            ]);

            $logger->log(
                board: $board,
                user: $user,
                action: 'card.created',
                properties: [
                    'title' => $card->title,
                    'column_id' => $column->id,
                    'column_name' => $column->name,
                ],
                card: $card,
            );
        }
    }
}
