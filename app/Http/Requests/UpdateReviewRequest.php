<?php

namespace App\Http\Requests;

class UpdateReviewRequest extends StoreReviewRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'comment' => ['nullable', 'string'],
        ]);
    }
}
