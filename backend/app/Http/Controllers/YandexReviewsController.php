<?php

namespace App\Http\Controllers;

use App\Http\Resources\YandexReviewResource;
use App\Services\Yandex\Exceptions\YandexParserException;
use App\Services\Yandex\YandexReviewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class YandexReviewsController extends Controller
{
    public function __construct(private readonly YandexReviewsService $service)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $settings = Auth::user()?->yandexSettings;

        if (! $settings) {
            return response()->json([
                'message' => 'Сначала укажите ссылку на Яндекс.Карты в настройках.',
            ], 422);
        }

        $limit = (int) $request->query('limit', 10);
        $limit = max(1, min(20, $limit));

        try {
            $reviews = $this->service->fetchReviews($settings->yandex_url, $limit);
        } catch (YandexParserException $exception) {
            Log::warning('Yandex reviews parser error', ['message' => $exception->getMessage()]);

            return response()->json([
                'message' => 'Не удалось получить отзывы с Яндекс.Карт. Проверьте ссылку или попробуйте позже.',
            ], 422);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Неожиданная ошибка при получении отзывов Яндекс.Карт.',
            ], 422);
        }

        return YandexReviewResource::collection($reviews)->response();
    }
}
