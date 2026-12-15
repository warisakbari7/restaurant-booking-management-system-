<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Laravel\Sanctum\Sanctum;

class RoleMiddlewareTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_manager_can_access_manager_routes(): void
    {
        $user = User::factory()->create(
            [
                'role_id' => Role::where('name', 'Manager')->value('id')
            ]
        );
        Sanctum::actingAs($user);
        $response = $this->getJson('api/manager-test');
        $response->assertOk();
    }

    public function test_customer_cannot_access_manager_routes() : void
    {
        $user = User::factory()->create(
            [
                'role_id' => Role::where('name', 'Customer')->value('id'),
            ]
        );
        Sanctum::actingAs($user);
        $response = $this->getJson('/api/manager-test');
        $response->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_manager_routes() : void 
    {

        $response = $this->getJson('/api/manager-test');
        $response->assertUnauthorized();
    }
}
