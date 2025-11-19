<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateYandexSettingsRequest;
use App\Models\YandexSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class YandexSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = Auth::user()?->yandexSettings;

        return response()->json([
            'yandex_url' => $settings?->yandex_url,
        ]);
    }

    public function update(UpdateYandexSettingsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $userId = Auth::id();

        if (! $userId) {
            abort(401);
        }

        $settings = YandexSettings::updateOrCreate(
            ['user_id' => $userId],
            ['yandex_url' => $data['yandex_url']]
        );

        return response()->json([
            'yandex_url' => $settings->yandex_url,
        ]);
    }
}
