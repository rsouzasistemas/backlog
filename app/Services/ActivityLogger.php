<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Board;
use App\Models\Card;
use App\Models\User;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        Board $board,
        User $user,
        string $action,
        array $properties = [],
        ?Card $card = null,
    ): Activity {
        return Activity::query()->create([
            'board_id' => $board->id,
            'card_id' => $card?->id,
            'user_id' => $user->id,
            'action' => $action,
            'properties' => $properties === [] ? null : $properties,
            'created_at' => now(),
        ]);
    }
}
