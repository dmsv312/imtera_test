<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class YandexUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = parse_url($value, PHP_URL_HOST) ?? '';
        $path = parse_url($value, PHP_URL_PATH) ?? '';

        if (!Str::endsWith($host, ['yandex.ru', 'yandex.com'])) {
            $fail('Ссылка должна вести на Яндекс.Карты.');
            return;
        }

        if (!Str::contains($path, '/maps/org/')) {
            $fail('Укажите ссылку на карточку организации Яндекс.Карт.');
            return;
        }

        if (!Str::of($path)->finish('/')->endsWith('/reviews/')) {
            $fail('Ссылка должна указывать на страницу отзывов (заканчиваться на /reviews/).');
        }
    }
}
