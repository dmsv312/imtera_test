<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Services\Yandex\DTO\YandexSummaryDTO;

/** @mixin YandexSummaryDTO */
class YandexSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'rating' => $this->resource->rating,
            'ratings_count' => $this->resource->ratingsCount,
            'url' => $this->resource->url,
        ];
    }
}
