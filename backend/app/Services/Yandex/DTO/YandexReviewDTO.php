<?php

namespace App\Services\Yandex\DTO;

use Carbon\CarbonInterface;

class YandexReviewDTO
{
    public function __construct(
        public readonly ?string $author,
        public readonly ?CarbonInterface $date,
        public readonly ?int $rating,
        public readonly string $text,
    ) {
    }
}
