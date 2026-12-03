<?php

namespace App\Http\Requests;

use App\Models\BoardColumn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestroyColumnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var BoardColumn $column */
        $column = $this->route('column');
        $boardId = $column->board_id;

        return [
            'move_to_column_id' => [
                'nullable',
                'integer',
                Rule::exists('board_columns', 'id')
                    ->where('board_id', $boardId)
                    ->whereNull('deleted_at'),
                Rule::notIn([$column->id]),
            ],
        ];
    }
}
