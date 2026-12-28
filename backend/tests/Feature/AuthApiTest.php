<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthApiTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_customer_can_register_successfully(): void
    {
        $password = fake()->password(8,20);
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+4917612345' . (string) fake()->numberBetween(100,999),
            'email' => fake()->unique()->safeEmail(),
            'password' => $password,
            'password_confirmation' => $password,
        ]);
        $response->assertCreated();
        $response->assertJsonStructure([
            'message',
            'user' => [
                'first_name',
                'last_name',
                'email',
                'phone'
            ],
            'token'
        ]);
        $user = $response->json('user');
        $user = User::where('email', $user['email'])->first();
        $roleId = Role::where('name', 'Customer')->value('id');
        $this->assertDatabaseHas('users',
        [
            'id' => $user->id,
            'role_id' => $roleId
        ]);
        $this->assertNotEmpty($response->json('token'));
        $this->assertNotNull($user);

        $this->assertTrue(Hash::check($password, $user->password));

    }

    public function test_customer_cannot_register_with_existing_email(): void
    {
        $password = fake()->password(8,20);
        $email = fake()->email();
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+4917612345' . (string) fake()->numberBetween(100,999),
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
        $response->assertCreated();
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+4917612341' . (string) fake()->numberBetween(100,999),
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
        $response->assertUnprocessable();
        $this->assertDatabaseHas('users',
        [
            'email' => $email
        ]);
        $this->assertEquals(1, User::where('email', $email)->count());
    }

    public function test_customer_cannot_register_with_existing_phone_number(): void
    {
        $password = fake()->password();
        $phone = '+4917612341' . (string) fake()->numberBetween(100,999);
         
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => $phone,
            'password' => $password,
            'password_confirmation' => $password
        ]);
        $response->assertCreated();
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => $phone,
            'password' => $password,
            'password_confirmation' => $password
        ]);
        $response->assertunprocessable();

        $this->assertEquals(1, User::where('phone', '+4712345234545')->count());
    }

    public function test_customer_cannot_register_with_unmatched_password_confirmation(): void
    {
        $email = fake()->unique()->safeEmail();
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+4917612341' . (string) fake()->numberBetween(100,999),
            'email' => $email,
            'password' => 'pass@1234',
            'password_confirmation' => 'pass@1234@diff'
        ]);
        $response->assertUnprocessable();
        $this->assertDatabaseMissing('users',
        ['email' => $email]);
    }

    public function test_customer_cannot_register_without_required_fields(): void
    {
        $userCount = User::count();
        $response = $this->postJson('/api/register',[]);
        $response->assertunprocessable();
        $response->assertJsonValidationErrors(
            [
                'first_name', 'last_name', 'phone', 'email', 'password',
            ]
        );
        $this->assertDatabaseCount('users', $userCount);
    }

    public function test_customer_cannot_register_with_invalid_email_and_phone(): void
    {
        $password = fake()->password();
        $userCount = User::count();
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '123',
            'email' => 'invalid-email',
            'password' => $password,
            'password_confirmation' => $password
        ]);
        $response->assertUnprocessable();
        $this->assertDatabaseCount('users', $userCount);
        $response->assertJsonValidationErrors(
            ['phone', 'email']
        );
    }

    public function test_customer_cannot_assign_themselves_an_admin_role(): void
    {
        $password = fake()->password();
        $adminRoleId = Role::where('name', 'admin')->value('id');
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'password' => $password,
            'password_confirmation' => $password,
            'phone' => '+4917612341' . (string) fake()->numberBetween(100,999),
            'email' => fake()->unique()->safeEmail(),
            'role_id' => $adminRoleId
        ]);
        $response->assertCreated();
        $userEmail = $response->json('user.email');
        $this->assertDatabaseHas('users',
        [
            'email' => $userEmail,
            'role_id' => Role::where('name', 'Customer')->value('id')
        ]);
    }

    public function test_customer_can_access_protected_route_with_registered_token(): void
    {
        $password = fake()->password(8,20);
        $response = $this->postJson('/api/register',
        [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+4917612341' . (string) fake()->numberBetween(100,999),
            'password' => $password,
            'password_confirmation' => $password
        ]);
        $response->assertCreated();
        $userEmail = $response->json('user.email');
        $token = $response->json('token');
        $response = $this->withToken($token)->getJson('/api/user');
        $response->assertOk();
        $this->assertDatabaseHas('users',
        [
            'email' => $userEmail
        ]);
    }
}
