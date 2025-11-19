<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Services\Yandex\DTO\YandexReviewDTO;

/** @mixin YandexReviewDTO */
class YandexReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'author' => $this->resource->author,
            'date' => $this->resource->date?->toIso8601String(),
            'rating' => $this->resource->rating,
            'text' => $this->resource->text,
        ];
    }
}
