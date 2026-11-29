<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Screening;
use App\Models\Ticket;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CinemaApiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = DatabaseSeeder::class;

    private const RESOURCES = [
        'cinemas', 'halls', 'genres', 'actors', 'movies', 'screenings', 'customers',
        'promo-codes', 'orders', 'tickets', 'payments', 'reviews', 'users',
    ];

    private array $tokens = [];

    private function as(string $role): self
    {
        $this->tokens[$role] ??= $this->postJson('/api/auth/login', [
            'email' => "$role@cinema.test",
            'password' => "{$role}123",
        ])->assertOk()->json('token');

        // The JWT guard caches the user between requests inside one test, reset it
        $this->app['auth']->forgetGuards();
        $this->app['tymon.jwt']->unsetToken();

        return $this->withHeader('Authorization', 'Bearer '.$this->tokens[$role]);
    }

    private function futureScreening(): Screening
    {
        return Screening::with('hall')->where('starts_at', '>', now()->addDay())->firstOrFail();
    }

    private function freeSeat(Screening $screening, int $skip = 0): array
    {
        $taken = Ticket::where('screening_id', $screening->id)->where('status', '!=', 'cancelled')
            ->get()->map(fn ($t) => "$t->seat_row:$t->seat_number")->all();
        for ($r = 1; $r <= $screening->hall->rows_count; $r++) {
            for ($n = 1; $n <= $screening->hall->seats_per_row; $n++) {
                if (!in_array("$r:$n", $taken, true) && $skip-- <= 0) {
                    return ['row' => $r, 'number' => $n];
                }
            }
        }
        $this->fail('No free seats');
    }

    private function order(array $seats, ?string $promo = null): TestResponse
    {
        return $this->as('client')->postJson('/api/orders', array_filter([
            'screening_id' => $this->futureScreening()->id,
            'seats' => $seats,
            'promo_code' => $promo,
        ]));
    }

    public function test_every_resource_has_a_paginated_list_for_admin(): void
    {
        foreach (self::RESOURCES as $resource) {
            $this->as('admin')->getJson("/api/$resource?page=1&itemsPerPage=2")
                ->assertOk()
                ->assertJsonStructure(['data', 'meta' => ['page', 'itemsPerPage', 'totalItems', 'totalPages']])
                ->assertJsonPath('meta.itemsPerPage', 2);
        }
    }

    public function test_filters_work_on_new_entities(): void
    {
        $this->as('client')->getJson('/api/cinemas?city=kyiv')->assertOk()->assertJsonPath('meta.totalItems', 1);
        $this->as('client')->getJson('/api/halls?type=IMAX')->assertOk()->assertJsonPath('data.0.type', 'IMAX');
        $this->as('manager')->getJson('/api/promo-codes?discount_type=fixed&is_active=true')->assertOk()
            ->assertJsonPath('meta.totalItems', 2);
        $this->as('manager')->getJson('/api/orders?status=paid&total[gte]=100&sort=total&order=desc')->assertOk();
        $this->as('client')->getJson('/api/reviews?rating[gte]=8')->assertOk();
        $this->as('client')->getJson('/api/movies?genre_id=1')->assertOk();
        $this->as('client')->getJson('/api/cinemas?is_active=maybe')->assertStatus(400);
    }

    public function test_role_access(): void
    {
        $this->getJson('/api/genres')->assertUnauthorized();
        $this->as('client')->postJson('/api/genres', ['name' => 'Noir'])->assertForbidden();
        $this->as('client')->getJson('/api/promo-codes')->assertForbidden();
        $this->as('client')->getJson('/api/reports/sales')->assertForbidden();
        $id = $this->as('manager')->postJson('/api/genres', ['name' => 'Noir'])->assertCreated()->json('id');
        $this->as('manager')->patchJson("/api/genres/$id", ['description' => 'Dark crime films'])->assertOk();
        $this->as('manager')->deleteJson("/api/genres/$id")->assertForbidden();
        $this->as('admin')->deleteJson("/api/genres/$id")->assertNoContent();
    }

    public function test_crud_for_catalog_entities(): void
    {
        $cinema = $this->as('manager')->postJson('/api/cinemas', ['name' => 'Kinoland Test', 'city' => 'Odesa', 'address' => 'Derybasivska St, 1'])
            ->assertCreated()->json();
        $hall = $this->as('manager')->postJson('/api/halls', ['cinema_id' => $cinema['id'], 'name' => 'Hall 1', 'type' => '2D', 'rows_count' => 5, 'seats_per_row' => 5])
            ->assertCreated()->json();
        $this->as('manager')->postJson('/api/halls', ['cinema_id' => $cinema['id'], 'name' => 'Hall 1', 'type' => '3D', 'rows_count' => 5, 'seats_per_row' => 5])
            ->assertUnprocessable();
        $actor = $this->as('manager')->postJson('/api/actors', ['first_name' => 'Ivan', 'last_name' => 'Franko'])->assertCreated()->json();
        $movie = $this->as('manager')->postJson('/api/movies', [
            'title' => 'Test Movie', 'duration_minutes' => 100, 'genre_ids' => [1, 2],
            'actors' => [['id' => $actor['id'], 'character_name' => 'Hero']],
        ])->assertCreated()->assertJsonCount(2, 'genres')->assertJsonPath('actors.0.pivot.character_name', 'Hero')->json();
        $this->as('manager')->patchJson("/api/movies/{$movie['id']}", ['genre_ids' => [3]])->assertOk()->assertJsonCount(1, 'genres');
        $this->as('client')->getJson("/api/actors/{$actor['id']}")->assertOk()->assertJsonPath('movies.0.title', 'Test Movie');
        $this->as('manager')->putJson("/api/cinemas/{$cinema['id']}", ['name' => 'Kinoland Sea', 'city' => 'Odesa', 'address' => 'Derybasivska St, 2'])
            ->assertOk()->assertJsonPath('name', 'Kinoland Sea');
        $this->as('admin')->deleteJson("/api/cinemas/{$cinema['id']}")->assertNoContent();
        $this->as('admin')->getJson("/api/halls/{$hall['id']}")->assertNotFound();
    }

    public function test_order_with_promo_code_and_payment(): void
    {
        $screening = $this->futureScreening();
        $promo = PromoCode::where('code', 'WELCOME10')->first();
        $usedBefore = $promo->used_count;

        $order = $this->order([$this->freeSeat($screening), $this->freeSeat($screening, 1)], 'WELCOME10')
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonCount(2, 'tickets')
            ->json();
        $this->assertEqualsWithDelta($order['subtotal'] * 0.9, $order['total'], 0.01);
        $this->assertSame($usedBefore + 1, $promo->refresh()->used_count);

        $this->as('client')->postJson("/api/orders/{$order['id']}/pay", ['method' => 'card'])
            ->assertOk()
            ->assertJsonPath('order.status', 'paid')
            ->assertJsonPath('order.tickets.0.status', 'paid')
            ->assertJsonPath('payment.status', 'succeeded');
        $this->as('client')->postJson("/api/orders/{$order['id']}/pay", ['method' => 'card'])->assertUnprocessable();

        // Cancelling a paid order refunds it and frees the seats
        $this->as('client')->postJson("/api/orders/{$order['id']}/cancel")
            ->assertOk()->assertJsonPath('status', 'cancelled')->assertJsonPath('payments.0.status', 'refunded');
        $this->order([['row' => $order['tickets'][0]['seat_row'], 'number' => $order['tickets'][0]['seat_number']]])->assertCreated();
    }

    public function test_seat_conflicts_and_bad_promo_codes(): void
    {
        $screening = $this->futureScreening();
        $seat = $this->freeSeat($screening);
        $this->order([$seat])->assertCreated();
        $this->order([$seat])->assertUnprocessable()->assertJsonValidationErrors('seats.0');
        $this->order([['row' => 99, 'number' => 1]])->assertUnprocessable();
        $this->order([$this->freeSeat($screening)], 'SUMMER2026')->assertUnprocessable()->assertJsonValidationErrors('promo_code');
        $this->order([$this->freeSeat($screening)], 'NOPE')->assertUnprocessable();
    }

    public function test_client_sees_only_own_orders(): void
    {
        $foreign = Order::where('customer_id', '!=', 1)->firstOrFail();
        $this->as('client')->getJson("/api/orders/{$foreign->id}")->assertForbidden();
        $this->as('client')->postJson("/api/orders/{$foreign->id}/cancel")->assertForbidden();
        $customers = collect($this->as('client')->getJson('/api/orders?itemsPerPage=100')->json('data'))->pluck('customer_id')->unique();
        $this->assertTrue($customers->every(fn ($id) => $id === 1));
        $this->as('manager')->getJson("/api/orders/{$foreign->id}")->assertOk();
    }

    public function test_manager_takes_cash_payment(): void
    {
        $screening = $this->futureScreening();
        $order = $this->as('manager')->postJson('/api/orders', [
            'customer_id' => 5, 'screening_id' => $screening->id, 'seats' => [$this->freeSeat($screening)],
        ])->assertCreated()->json();
        $this->as('manager')->postJson('/api/payments', ['order_id' => $order['id'], 'method' => 'cash'])
            ->assertCreated()->assertJsonPath('order.status', 'paid');
    }

    public function test_cron_command_expires_stale_reservations(): void
    {
        $screening = $this->futureScreening();
        $seat = $this->freeSeat($screening);
        // A promo code used only by this order (seeded stale orders also give their uses back)
        $promo = PromoCode::create(['code' => 'CRON1', 'discount_type' => 'fixed', 'discount_value' => 10]);
        $order = Order::findOrFail($this->order([$seat], 'CRON1')->assertCreated()->json('id'));
        $this->assertSame(1, $promo->refresh()->used_count);

        $this->travel(\App\Services\OrderService::RESERVATION_MINUTES + 1)->minutes();
        $this->artisan('orders:expire-reservations')->assertSuccessful();

        $this->assertSame('expired', $order->refresh()->status);
        $this->assertTrue($order->tickets->every(fn ($t) => $t->status === 'cancelled'));
        $this->assertSame(0, $promo->refresh()->used_count);
        $this->assertSame(0, Order::where('status', 'pending')->where('expires_at', '<', now())->count());
        // The seat can be booked again
        $this->order([$seat])->assertCreated();
    }

    public function test_promo_code_cron_and_validation(): void
    {
        PromoCode::where('code', 'VIP100')->update(['used_count' => 5]);
        $this->artisan('promo-codes:deactivate')->assertSuccessful();
        $this->assertFalse(PromoCode::where('code', 'VIP100')->first()->is_active);
        $this->assertFalse(PromoCode::where('code', 'SUMMER2026')->first()->is_active);
        $this->assertTrue(PromoCode::where('code', 'WELCOME10')->first()->is_active);
        $this->as('manager')->postJson('/api/promo-codes', ['code' => 'BIG', 'discount_type' => 'percent', 'discount_value' => 150])
            ->assertUnprocessable();
        $this->as('manager')->postJson('/api/promo-codes', ['code' => 'NEW5', 'discount_type' => 'fixed', 'discount_value' => 5])
            ->assertCreated()->assertJsonPath('used_count', 0);
    }

    public function test_reviews_moderation(): void
    {
        $review = $this->as('client')->postJson('/api/reviews', ['movie_id' => 30, 'rating' => 9, 'comment' => 'Great', 'is_approved' => true])
            ->assertCreated()->assertJsonPath('is_approved', false)->assertJsonPath('customer_id', 1)->json();
        $this->as('client')->postJson('/api/reviews', ['movie_id' => 30, 'rating' => 5])->assertUnprocessable();
        $this->as('manager')->patchJson("/api/reviews/{$review['id']}", ['is_approved' => true])->assertOk()->assertJsonPath('is_approved', true);
        $this->as('client')->getJson('/api/movies/30')->assertOk()->assertJsonStructure(['rating', 'reviews_count']);
        $foreign = \App\Models\Review::where('customer_id', '!=', 1)->first();
        $this->as('client')->deleteJson("/api/reviews/{$foreign->id}")->assertForbidden();
        $this->as('client')->deleteJson("/api/reviews/{$review['id']}")->assertNoContent();
    }

    public function test_seat_map_and_sales_report(): void
    {
        $screening = $this->futureScreening();
        $this->as('client')->getJson("/api/screenings/{$screening->id}/seats")
            ->assertOk()->assertJsonStructure(['screening', 'ticket_price', 'rows', 'seats_per_row', 'free', 'taken', 'map']);
        $report = $this->as('manager')->getJson('/api/reports/sales?from=2026-01-01&to=2027-12-31')->assertOk()->json();
        $this->assertGreaterThan(0, $report['totals']['revenue']);
        $this->assertEqualsWithDelta(Order::where('status', 'paid')->sum('total'), $report['totals']['revenue'], 0.01);
    }
}
