<?php

namespace Tests\Feature;

use App\Models\Gadget;
use App\Models\PriceAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PriceAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_access_price_alerts_without_token(): void
    {
        $this->getJson('/api/gadgets/1/price-alerts')->assertStatus(401);
        $this->postJson('/api/gadgets/1/price-alerts', ['threshold_price' => 3000000])->assertStatus(401);
        $this->deleteJson('/api/gadgets/1/price-alerts/1')->assertStatus(401);
    }

    public function test_user_can_create_and_list_price_alerts_ordered_by_threshold_desc(): void
    {
        $user = User::factory()->create();
        $gadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        $first = $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 3800000,
            'note' => 'Target flash sale',
        ]);

        $first->assertStatus(201)
            ->assertJson([
                'message' => 'Alert harga berhasil ditambahkan',
            ])
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'gadget_id', 'threshold_price', 'note', 'is_triggered', 'created_at'],
            ])
            ->assertJsonPath('data.gadget_id', $gadget->id)
            ->assertJsonPath('data.threshold_price', 3800000)
            ->assertJsonPath('data.note', 'Target flash sale')
            ->assertJsonPath('data.is_triggered', false);

        $second = $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 4200000,
        ]);

        $second->assertStatus(201)
            ->assertJsonPath('data.threshold_price', 4200000)
            ->assertJsonPath('data.note', null);

        $list = $this->getJson('/api/gadgets/' . $gadget->id . '/price-alerts');

        $list->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.threshold_price', 4200000)
            ->assertJsonPath('data.1.threshold_price', 3800000);
    }

    public function test_cannot_create_more_than_three_price_alerts_per_gadget(): void
    {
        $user = User::factory()->create();
        $gadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        foreach ([4500000, 4200000, 3900000] as $price) {
            $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
                'threshold_price' => $price,
            ])->assertStatus(201);
        }

        $fourth = $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 3500000,
        ]);

        $fourth->assertStatus(422)
            ->assertJsonValidationErrors(['gadget']);

        $this->assertDatabaseCount('price_alerts', 3);
    }

    public function test_cannot_create_price_alert_for_non_wishlist_gadget(): void
    {
        $user = User::factory()->create();
        $purchased = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'purchased',
            'current_price' => 5000000,
        ]);
        $dropped = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'dropped',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/gadgets/' . $purchased->id . '/price-alerts', [
            'threshold_price' => 4000000,
        ])->assertStatus(422)->assertJsonValidationErrors(['gadget']);

        $this->postJson('/api/gadgets/' . $dropped->id . '/price-alerts', [
            'threshold_price' => 4000000,
        ])->assertStatus(422)->assertJsonValidationErrors(['gadget']);

        $this->assertDatabaseCount('price_alerts', 0);
    }

    public function test_cannot_create_price_alert_when_threshold_is_not_lower_than_current_price(): void
    {
        $user = User::factory()->create();
        $gadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 5000000,
        ])->assertStatus(422)->assertJsonValidationErrors(['threshold_price']);

        $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 5500000,
        ])->assertStatus(422)->assertJsonValidationErrors(['threshold_price']);

        $this->assertDatabaseCount('price_alerts', 0);
    }

    public function test_cannot_create_duplicate_threshold_price_on_same_gadget(): void
    {
        $user = User::factory()->create();
        $gadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 4000000,
        ])->assertStatus(201);

        $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 4000000,
            'note' => 'Duplikat',
        ])->assertStatus(422)->assertJsonValidationErrors(['threshold_price']);

        $this->assertDatabaseCount('price_alerts', 1);
    }

    public function test_user_can_delete_own_price_alert(): void
    {
        $user = User::factory()->create();
        $gadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);
        $alert = PriceAlert::create([
            'gadget_id' => $gadget->id,
            'threshold_price' => 4200000,
            'note' => 'Promo awal',
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/gadgets/' . $gadget->id . '/price-alerts/' . $alert->id);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Alert harga berhasil dihapus',
            ]);

        $this->assertDatabaseMissing('price_alerts', [
            'id' => $alert->id,
        ]);
    }

    public function test_user_cannot_access_or_delete_other_users_price_alerts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherGadget = Gadget::factory()->create([
            'user_id' => $otherUser->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);
        $otherAlert = PriceAlert::create([
            'gadget_id' => $otherGadget->id,
            'threshold_price' => 4100000,
        ]);
        $ownGadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/gadgets/' . $otherGadget->id . '/price-alerts')->assertStatus(404);
        $this->postJson('/api/gadgets/' . $otherGadget->id . '/price-alerts', [
            'threshold_price' => 4000000,
        ])->assertStatus(404);
        $this->deleteJson('/api/gadgets/' . $otherGadget->id . '/price-alerts/' . $otherAlert->id)->assertStatus(404);
        $this->deleteJson('/api/gadgets/' . $ownGadget->id . '/price-alerts/' . $otherAlert->id)->assertStatus(404);
    }

    public function test_is_triggered_reflects_gadget_current_price(): void
    {
        $user = User::factory()->create();
        $gadget = Gadget::factory()->create([
            'user_id' => $user->id,
            'status' => 'wishlist',
            'current_price' => 5000000,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/gadgets/' . $gadget->id . '/price-alerts', [
            'threshold_price' => 4500000,
        ])->assertStatus(201)->assertJsonPath('data.is_triggered', false);

        $gadget->update(['current_price' => 4400000]);

        $this->getJson('/api/gadgets/' . $gadget->id . '/price-alerts')
            ->assertStatus(200)
            ->assertJsonPath('data.0.is_triggered', true);
    }
}
