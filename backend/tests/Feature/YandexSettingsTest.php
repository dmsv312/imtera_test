<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\YandexSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class YandexSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_settings_receives_null(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJson([
                'yandex_url' => null,
            ]);
    }

    public function test_user_can_store_settings(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'yandex_url' => 'https://yandex.ru/maps/org/test/123/reviews/',
        ];

        $this->postJson('/api/settings', $payload)
            ->assertOk()
            ->assertJson($payload);

        $this->assertDatabaseHas('yandex_settings', [
            'user_id' => $user->id,
            'yandex_url' => $payload['yandex_url'],
        ]);
    }

    public function test_user_can_update_settings_and_single_row_persists(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/old/111/reviews/',
        ]);

        $updatedUrl = 'https://yandex.com/maps/org/new/222/reviews/';

        $this->postJson('/api/settings', ['yandex_url' => $updatedUrl])
            ->assertOk()
            ->assertJson([
                'yandex_url' => $updatedUrl,
            ]);

        $this->assertDatabaseHas('yandex_settings', [
            'user_id' => $user->id,
            'yandex_url' => $updatedUrl,
        ]);

        $this->assertDatabaseCount('yandex_settings', 1);
    }

    public function test_non_yandex_url_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/settings', ['yandex_url' => 'https://google.com/maps'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['yandex_url']);
    }
}
