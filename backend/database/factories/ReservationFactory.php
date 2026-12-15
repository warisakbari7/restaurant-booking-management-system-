<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {

        $dateTime = now()->addDay()->addHours(2);
        return [
            'reservation_date' => $dateTime->toDateString(),
            'reservation_time' => $dateTime->format('H:i:s'),
            'guest_count' => fake()->numberBetween(1,8),
            'status' => 'Pending'
        ];
    }
}
