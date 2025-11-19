<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\YandexUrl;

class UpdateYandexSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'yandex_url' => ['required', 'string', 'max:2048', 'url', new YandexUrl()],
        ];
    }
}
