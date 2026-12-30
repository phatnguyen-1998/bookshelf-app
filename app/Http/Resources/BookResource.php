<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $averageRating = $this->reviews_avg_rating;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            'published_date' => $this->published_date,
            // 説明は詳細（reviews を読み込んだ場合）だけ返す
            'description' => $this->when($this->relationLoaded('reviews'), $this->description),
            'image_url' => $this->image_url,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
            'average_rating' => $averageRating === null ? null : round($averageRating, 1),
            'reviews_count' => $this->reviews_count,
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }
}
