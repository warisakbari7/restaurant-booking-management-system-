<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Reservation;
use App\Services\ReservationService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

class ReservationServiceTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_pending_reservation_can_be_confirmed() : void
    {
        $user = User::factory()->create();
        $dateTime = now()->addDay();
        $reservation = Reservation::factory()->for($user)->create(
            [
                'reservation_date' => $dateTime->toDateString(),
                'reservation_time' => $dateTime->format('H:i:s'),
                'guest_count' => 3,
                'status' => 'Pending'
            ]
        );

        $service = new ReservationService();
        $reservation = $service->updateReservationStatus($reservation->id, 'Confirmed');
        $this->assertEquals('Confirmed', $reservation->status);
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Confirmed'
        ]);

    }

    public function test_pending_reservation_cannot_be_completed_directly() : void
    {
        $user = User::factory()->create();
        $dateTime = now()->addDay();
        $reservation = Reservation::factory()->for($user)->create(
            [
                'reservation_date' => $dateTime->toDateString(),
                'reservation_time' => $dateTime->format('H:i:s'),
                'guest_count' => 3,
                'status' => 'Pending'
            ]
        );
        $service = new ReservationService();
        try{
            $reservation = $service->updateReservationStatus($reservation->id, 'Completed');
            $this->fail('Expected InvalidArgumentException was not thrown.');

        }
        catch(InvalidArgumentException $ex)
        {
            $this->assertEquals('Invalid reservation status transition.', $ex->getMessage());
        }
        $this->assertDatabaseHas('reservations', 
        [
            'id' => $reservation->id,
            'status' => 'Pending'
        ]);

    }

    public function test_confirmed_reservation_can_be_checked_in() : void
    {
        $user = User::factory()->create();
        $reservation = Reservation::factory()->for($user)->create(
            [
                'status' => 'Confirmed'
            ]
        );
        $service = new ReservationService();
        $reservation = $service->updateReservationStatus($reservation->id, 'Checked In');
        $this->assertEquals('Checked In', $reservation->status);
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Checked In'
        ]);
    }

    public function test_confirmed_reservation_can_be_marked_as_no_show() : void
    {
        $user = User::factory()->create();
        $reservation = Reservation::factory()->for($user)->create(['status' => 'Confirmed']);
        $reservation = app(ReservationService::class)->updateReservationStatus($reservation->id, 'No Show');
        $this->assertEquals('No Show', $reservation->status);
        $this->assertDatabaseHas('reservations', 
        [
            'id' => $reservation->id,
            'status' => 'No Show'
        ]);
    }

    public function test_completed_reservation_cannot_be_Confirmed_again() : void
    {
        $user = User::factory()->create();
        $reservation = Reservation::factory()->for($user)->create(
            [
                'status' => 'Completed'
            ]
        );
        try{
            $reservation = app(ReservationService::class)->updateReservationStatus($reservation->id, 'Confirmed');
            $this->fail('Expected InvalidArgumentException was not thrown.');
        }
        catch(InvalidArgumentException $ex)
        {
            $this->assertEquals('Invalid reservation status transition.', $ex->getMessage());
        }

         $this->assertDatabaseHas('reservations',
            [
                'id' => $reservation->id,
                'status' => 'Completed'
            ]);
    }

    public function test_updating_status_of_nonexistent_reservation_throws_exception() : void
    {
        $this->expectException(ModelNotFoundException::class);
        app(ReservationService::class)->updateReservationStatus(-1, 'Confirmed');
    }

    public function test_cancelled_reservatoin_cannot_be_confirmed_again() : void
    {
        $user = User::factory()->create();
        $reservation = Reservation::factory()->for($user)->create(
            [
                'status' => "Cancelled"
            ]
        );
        try
        {
            app(ReservationService::class)->updateReservationStatus($reservation->id, 'Confirmed');
            $this->fail('Expected InvalidArgumentException was not thrown.');
        }
        catch(InvalidArgumentException $ex)
        {
            $this->assertEquals('Invalid reservation status transition.', $ex->getMessage());
        }
        $this->assertDatabaseHas('reservations',
            [
                'id' => $reservation->id,
                'status' => 'Cancelled'
            ]);
    }

    public function test_no_show_reservation_cannot_be_confirmed_again() : void
    {
        $user = User::factory()->create();
        $reservation = Reservation::factory()->for($user)->create(
            [
                'status' => 'No Show'
            ]
        );
        try
        {
            app(ReservationService::class)->updateReservationStatus($reservation->id, 'Confirmed');
            $this->fail('Expected InvalidArgumentException was not thrown.');
        }
        catch(InvalidArgumentException $ex)
        {
            $this->assertEquals('Invalid reservation status transition.', $ex->getMessage());
        }
        $this->assertDatabaseHas('reservations', 
        [
            'id' => $reservation->id,
            'status' => 'No Show'
        ]);

    }
}
