<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\YandexSettings;
use App\Services\Yandex\DTO\YandexReviewDTO;
use App\Services\Yandex\DTO\YandexSummaryDTO;
use App\Services\Yandex\YandexReviewsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class YandexReviewsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_requires_settings(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/summary')
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_reviews_require_settings(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/reviews')
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_summary_endpoint_returns_data_from_service(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/demo/123/reviews/',
        ]);

        $dto = new YandexSummaryDTO(4.7, 142, $settings->yandex_url);

        $this->mock(YandexReviewsService::class, function ($mock) use ($settings, $dto) {
            $mock->shouldReceive('fetchSummary')
                ->once()
                ->with($settings->yandex_url)
                ->andReturn($dto);
        });

        $this->getJson('/api/summary')
            ->assertOk()
            ->assertJson([
                'rating' => 4.7,
                'ratings_count' => 142,
                'url' => $settings->yandex_url,
            ]);
    }

    public function test_reviews_endpoint_returns_collection(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/demo/123/reviews/',
        ]);

        $reviews = [
            new YandexReviewDTO('Alice', Carbon::parse('2024-02-01T10:00:00+03:00'), 5, 'Отличный сервис'),
            new YandexReviewDTO('Bob', Carbon::parse('2024-02-05T10:00:00+03:00'), 4, 'Неплохо'),
            new YandexReviewDTO(null, null, null, 'Нет комментариев'),
        ];

        $this->mock(YandexReviewsService::class, function ($mock) use ($settings, $reviews) {
            $mock->shouldReceive('fetchReviews')
                ->once()
                ->with($settings->yandex_url, 5)
                ->andReturn($reviews);
        });

        $this->getJson('/api/reviews?limit=5')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonFragment(['author' => 'Alice'])
            ->assertJsonFragment(['rating' => 4]);
    }
}
