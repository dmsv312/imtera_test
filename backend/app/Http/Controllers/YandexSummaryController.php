<?php

namespace App\Http\Controllers;

use App\Http\Resources\YandexSummaryResource;
use App\Services\Yandex\Exceptions\YandexParserException;
use App\Services\Yandex\YandexReviewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class YandexSummaryController extends Controller
{
    public function __construct(private readonly YandexReviewsService $service)
    {
    }

    public function __invoke(): JsonResponse
    {
        $settings = Auth::user()?->yandexSettings;

        if (! $settings) {
            return response()->json([
                'message' => 'Сначала укажите ссылку на Яндекс.Карты в настройках.',
            ], 422);
        }

        try {
            $summary = $this->service->fetchSummary($settings->yandex_url);
        } catch (YandexParserException $exception) {
            Log::warning('Yandex summary parser error', ['message' => $exception->getMessage()]);

            return response()->json([
                'message' => 'Не удалось получить данные с Яндекс.Карт. Проверьте ссылку или попробуйте позже.',
            ], 422);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Неожиданная ошибка при получении рейтинга Яндекс.Карт.',
            ], 422);
        }

        return (new YandexSummaryResource($summary))->response();
    }
}
