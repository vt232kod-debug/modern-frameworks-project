<?php

namespace Database\Seeders;

use App\Models\Actor;
use App\Models\Cinema;
use App\Models\Customer;
use App\Models\Genre;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\Screening;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PricingService;
use Faker\Factory;
use Illuminate\Database\Seeder;

/**
 * Demo data for the cinema network: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    private const GENRES = ['Action', 'Comedy', 'Drama', 'Sci-Fi', 'Horror', 'Animation', 'Thriller', 'Documentary', 'Romance', 'Adventure'];
    private const LANGUAGES = ['UA', 'EN', 'UA (subtitles)'];
    private const TITLES = [
        'Dune: Part Two', 'Oppenheimer', 'Interstellar', 'Inception', 'The Matrix', 'Toy Story', 'Shrek',
        'The Dark Knight', 'Pulp Fiction', 'Forrest Gump', 'Gladiator', 'Titanic', 'Avatar', 'Joker',
        'Parasite', 'The Godfather', 'Spirited Away', 'Coco', 'Up', 'Inside Out', 'Barbie', 'Alien',
        'Blade Runner 2049', 'Mad Max: Fury Road', 'The Shining', 'Get Out', 'La La Land', 'Whiplash',
        'Tenet', 'Arrival',
    ];
    private const CINEMAS = [
        ['Kinoland Center', 'Zhytomyr', 'Kyivska St, 77', [['Hall 1', '2D', 10, 12], ['Hall 2', '3D', 8, 10], ['VIP Lounge', 'VIP', 4, 6]]],
        ['Kinoland Ocean', 'Kyiv', 'Antonovycha St, 176', [['Hall 1', '2D', 12, 14], ['IMAX', 'IMAX', 14, 20], ['Hall 3', '3D', 9, 12]]],
        ['Kinoland Forum', 'Lviv', 'Pid Dubom St, 7B', [['Hall 1', '2D', 9, 14], ['Hall 2', '3D', 8, 12]]],
    ];

    public function run(): void
    {
        $faker = Factory::create('uk_UA');
        $faker->seed(2026);
        $pricing = app(PricingService::class);
        $paymentService = app(PaymentService::class);

        $halls = collect();
        foreach (self::CINEMAS as [$name, $city, $address, $cinemaHalls]) {
            $cinema = Cinema::create([
                'name' => $name, 'city' => $city, 'address' => $address,
                'phone' => $faker->numerify('+38044#######'), 'opens_at' => '09:00', 'closes_at' => '23:59',
            ]);
            foreach ($cinemaHalls as [$hallName, $type, $rows, $seats]) {
                $halls->push(Hall::create([
                    'cinema_id' => $cinema->id, 'name' => $hallName, 'type' => $type,
                    'rows_count' => $rows, 'seats_per_row' => $seats,
                ]));
            }
        }

        $genres = collect(self::GENRES)->map(fn (string $name) => Genre::create(['name' => $name, 'description' => $faker->realText(60)]));

        $actors = collect(range(1, 40))->map(fn () => Actor::create([
            'first_name' => $faker->firstName(),
            'last_name' => $faker->lastName(),
            'birth_date' => $faker->dateTimeBetween('-70 years', '-18 years')->format('Y-m-d'),
            'country' => $faker->randomElement(['Ukraine', 'USA', 'United Kingdom', 'France', 'Canada', 'Japan']),
            'biography' => $faker->realText(150),
        ]));

        $movies = collect(self::TITLES)->map(function (string $title) use ($faker, $genres, $actors) {
            $movie = Movie::create([
                'title' => $title,
                'description' => $faker->realText(120),
                'duration_minutes' => $faker->numberBetween(80, 190),
                'release_date' => $faker->dateTimeBetween('-5 years', '+1 month')->format('Y-m-d'),
                'age_rating' => $faker->randomElement(Movie::AGE_RATINGS),
            ]);
            $movie->genres()->attach($genres->random($faker->numberBetween(1, 3))->pluck('id'));
            foreach ($actors->random($faker->numberBetween(2, 5)) as $actor) {
                $movie->actors()->attach($actor->id, ['character_name' => $faker->firstName()]);
            }

            return $movie;
        });

        $screenings = collect(range(1, 80))->map(fn () => Screening::create([
            'movie_id' => $movies->random()->id,
            'hall_id' => $halls->random()->id,
            'starts_at' => today()->addDays($faker->numberBetween(-20, 14))
                ->setTime($faker->randomElement([10, 12, 14, 16, 18, 20, 22]), $faker->randomElement([0, 30])),
            'price' => $faker->randomElement([150, 180, 200, 250, 320]),
            'language' => $faker->randomElement(self::LANGUAGES),
        ]))->each(fn (Screening $s) => $s->load('hall'));

        $customers = collect(range(1, 50))->map(fn () => Customer::create([
            'first_name' => $faker->firstName(),
            'last_name' => $faker->lastName(),
            'email' => $faker->unique()->safeEmail(),
            'phone' => $faker->optional(0.8)->numerify('+38050#######'),
            'birth_date' => $faker->dateTimeBetween('-60 years', '-14 years')->format('Y-m-d'),
        ]));

        $promoCodes = collect([
            ['WELCOME10', PromoCode::TYPE_PERCENT, 10, null, null, null],
            ['STUDENT20', PromoCode::TYPE_PERCENT, 20, now()->subMonth(), now()->addMonths(3), 500],
            ['MINUS50', PromoCode::TYPE_FIXED, 50, null, now()->addMonth(), 100],
            ['SUMMER2026', PromoCode::TYPE_PERCENT, 15, '2026-06-01 00:00', '2026-08-31 23:59', null],
            ['VIP100', PromoCode::TYPE_FIXED, 100, null, null, 5],
        ])->map(fn (array $p) => PromoCode::create([
            'code' => $p[0], 'discount_type' => $p[1], 'discount_value' => $p[2],
            'valid_from' => $p[3], 'valid_until' => $p[4], 'max_uses' => $p[5],
        ]));
        $usablePromo = $promoCodes->take(3)->values();

        // Orders: past screenings are paid or cancelled, upcoming ones may also be pending
        $takenSeats = [];
        for ($i = 0; $i < 120; $i++) {
            $screening = $screenings->random();
            $seats = [];
            for ($s = 0, $count = $faker->numberBetween(1, 4); $s < $count; $s++) {
                do {
                    $row = $faker->numberBetween(1, $screening->hall->rows_count);
                    $number = $faker->numberBetween(1, $screening->hall->seats_per_row);
                    $key = "{$screening->id}:$row:$number";
                } while (isset($takenSeats[$key]));
                $takenSeats[$key] = true;
                $seats[] = [$row, $number];
            }

            $promo = $faker->boolean(25) ? $usablePromo->random() : null;
            $quote = $pricing->quote($screening, count($seats), $promo);
            $status = $screening->starts_at->isPast()
                ? $faker->randomElement([Order::STATUS_PAID, Order::STATUS_PAID, Order::STATUS_PAID, Order::STATUS_CANCELLED])
                : $faker->randomElement([Order::STATUS_PAID, Order::STATUS_PAID, Order::STATUS_PENDING, Order::STATUS_CANCELLED]);
            $createdAt = $screening->starts_at->copy()->subHours($faker->numberBetween(2, 96));
            if ($createdAt->isFuture()) {
                $createdAt = now()->subMinutes($faker->numberBetween(1, 600));
            }

            $order = new Order(['customer_id' => $customers->random()->id, 'screening_id' => $screening->id, 'promo_code_id' => $promo?->id]);
            $order->forceFill([
                'status' => $status,
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'total' => $quote['total'],
                // Some pending orders are already stale: the cron job will expire them
                'expires_at' => $status === Order::STATUS_PENDING ? now()->addMinutes($faker->randomElement([-30, -5, 5, 10])) : null,
                'paid_at' => $status === Order::STATUS_PAID ? $createdAt->copy()->addMinutes(3) : null,
                'created_at' => $createdAt,
            ])->save();
            $promo?->increment('used_count');

            $ticketStatus = match ($status) {
                Order::STATUS_PAID => Ticket::STATUS_PAID,
                Order::STATUS_PENDING => Ticket::STATUS_RESERVED,
                default => Ticket::STATUS_CANCELLED,
            };
            foreach ($seats as [$row, $number]) {
                Ticket::create([
                    'order_id' => $order->id, 'screening_id' => $screening->id, 'customer_id' => $order->customer_id,
                    'seat_row' => $row, 'seat_number' => $number, 'price' => $quote['ticket_price'], 'status' => $ticketStatus,
                ]);
                if ($ticketStatus === Ticket::STATUS_CANCELLED) {
                    unset($takenSeats["{$screening->id}:$row:$number"]);
                }
            }

            if ($status === Order::STATUS_PAID || ($status === Order::STATUS_CANCELLED && $faker->boolean(30))) {
                Payment::create([
                    'order_id' => $order->id,
                    'amount' => $order->total,
                    'method' => $faker->randomElement(Payment::METHODS),
                    'status' => $status === Order::STATUS_PAID ? Payment::STATUS_SUCCEEDED : Payment::STATUS_REFUNDED,
                    'transaction_ref' => $paymentService->transactionRef(),
                    'processed_at' => $createdAt->copy()->addMinutes(3),
                ]);
            }
        }

        $reviewed = [];
        for ($i = 0; $i < 80; $i++) {
            $movie = $movies->random();
            $customer = $customers->random();
            if (isset($reviewed["{$movie->id}:{$customer->id}"])) {
                continue;
            }
            $reviewed["{$movie->id}:{$customer->id}"] = true;
            Review::create([
                'movie_id' => $movie->id,
                'customer_id' => $customer->id,
                'rating' => $faker->numberBetween(4, 10),
                'comment' => $faker->optional(0.8)->realText(100),
                'is_approved' => $faker->boolean(75),
            ]);
        }

        // Demo accounts, one per role; the client owns customer #1
        User::create(['name' => 'Admin', 'email' => 'admin@cinema.test', 'password' => 'admin123', 'role' => User::ROLE_ADMIN]);
        User::create(['name' => 'Manager', 'email' => 'manager@cinema.test', 'password' => 'manager123', 'role' => User::ROLE_MANAGER]);
        $client = $customers->first();
        User::create([
            'name' => "{$client->first_name} {$client->last_name}",
            'email' => 'client@cinema.test',
            'password' => 'client123',
            'role' => User::ROLE_CLIENT,
            'customer_id' => $client->id,
        ]);
    }
}
