<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Reservation;
use Laravel\Sanctum\Sanctum;
use App\Models\Role;

class ManagerReservationApiTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_manager_can_confirm_pending_reservation() : void
    {
        $manager = User::factory()->create(['role_id' => Role::where('name','Manager')->value('id')]);
        $customer = User::factory()->create(['role_id' => Role::where('name','Customer')->value('id')]);
        Sanctum::actingAs($manager);
        $reservation = Reservation::factory()->for($customer)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status",['status' => 'Confirmed']);
        $response->assertOk();
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Confirmed'
        ]);

    }

    public function test_customer_cannot_updat_reservation_status() : void
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Customer')->value('id')]);
        Sanctum::actingAs($user);
        $reservation = Reservation::factory()->for($user)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status", ['status' => 'Confirmed']);
        $response->assertForbidden();
        $this->assertDatabaseHas('reservations', 
        [
            'id' => $reservation->id,
            'status'=>'Pending'
        ]);
    }

    public function test_admin_can_confirm_pending_reservation() : void 
    {
        $admin = User::factory()->create(['role_id' => Role::where("name","Admin")->value('id')]);
        Sanctum::actingAs($admin);
        $customer = User::factory()->create();
        $reservation = Reservation::factory()->for($customer)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status", ['status'=>'Confirmed']);
        $response->assertOk();
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Confirmed'
        ]);
    }

    public function test_receptionist_cannot_update_reservation_status() : void
    {
        $receptionist = User::factory()->create(['role_id'=>Role::where('name','Receptionist')->value('id')]);
        $customer = User::factory()->create(['role_id'=>Role::where('name','Customer')->value('id')]);
        Sanctum::actingAs($receptionist);
        $reservation = Reservation::factory()->for($customer)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status", ['status'=>'Confirmed']);
        $response->assertForbidden();
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Pending'
        ]);
    }

    public function test_manager_cannot_set_invalid_reservation_status() : void
    {
        $manager = User::factory()->create(['role_id' => Role::where('name', 'Manager')->value('id')]);
        $customer = User::factory()->create(['role_id' => Role::where('name', 'Customer')->value('id')]);
        Sanctum::actingAs($manager);
        $reservation = Reservation::factory()->for($customer)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status", ['status' => 'Approved']);
        $response->assertUnprocessable();
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Pending'
        ]);
    }

    public function test_manager_cannot_update_reservation_without_status() : void 
    {
        $manager = User::factory()->create(['role_id' => Role::where('name','Manager')->value('id')]);
        $customer = User::factory()->create(['role_id' => Role::where('name', 'Customer')->value('id')]);
        Sanctum::actingAs($manager);
        $reservation = Reservation::factory()->for($customer)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status", []);
        $response->assertUnprocessable();
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Pending'
        ]);
    }

    public function test_manager_cannot_update_nonexistent_reservations() : void
    {
        $manager = User::factory()->create(['role_id' => Role::where('name', 'Manager')->value('id')]);
        Sanctum::actingAs($manager);
        $response = $this->patchJson("/api/manager/reservations/-1/status", ['status' => 'Confirmed']);
        $response->assertNotFound();
    }

    public function test_unauthenticated_user_cannot_update_reservations_status() : void
    {
        $manager = User::factory()->create(['role_id' => Role::where('name', 'Manager')->value('id')]);
        $reservation = Reservation::factory()->for($manager)->create();
        $response = $this->patchJson("/api/manager/reservations/$reservation->id/status", ['status' => 'Confirmed']);
        $response->assertUnauthorized();
        $this->assertDatabaseHas('reservations',
        [
            'id' => $reservation->id,
            'status' => 'Pending'
        ]);
    }
}
