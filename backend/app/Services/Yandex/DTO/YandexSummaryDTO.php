<?php

namespace App\Services\Yandex\DTO;

class YandexSummaryDTO
{
    public function __construct(
        public readonly float $rating,
        public readonly int $ratingsCount,
        public readonly string $url,
    ) {
    }
}
