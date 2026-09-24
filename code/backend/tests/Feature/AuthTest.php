<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
    }

    public function test_register_success()
    {
        echo "\n[TEST] test_register_success\n";
        $data = [
            'name' => 'Test User',
            'email' => 'testuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $response = $this->postJson('/api/register', $data);
        dump($response->json());

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Registration successful!'
            ]);
        $this->assertDatabaseHas('users', ['email' => 'testuser@example.com']);
    }

    public function test_register_validation_error()
    {
        echo "\n[TEST] test_register_validation_error\n";
        $data = [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ];
        $response = $this->postJson('/api/register', $data);
        dump($response->json());
        $response->assertStatus(422);
    }

    public function test_register_duplicate_email()
    {
        echo "\n[TEST] test_register_duplicate_email\n";
        $user = User::factory()->create(['email' => 'duplicate@example.com']);
        $data = [
            'name' => 'Another User',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $response = $this->postJson('/api/register', $data);
        dump($response->json());
        $response->assertStatus(422);
    }

    public function test_login_success()
    {
        echo "\n[TEST] test_login_success\n";
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);
        $data = [
            'email' => 'login@example.com',
            'password' => 'password123',
        ];
        $response = $this->postJson('/same/login', $data);
        dump($response->json());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email']
            ]);
    }

    public function test_login_invalid_credentials()
    {
        echo "\n[TEST] test_login_invalid_credentials\n";
        $user = User::factory()->create([
            'email' => 'wrongpass@example.com',
            'password' => Hash::make('password123'),
        ]);
        $data = [
            'email' => 'wrongpass@example.com',
            'password' => 'wrongpassword',
        ];
        $response = $this->postJson('/same/login', $data);
        dump($response->json());
        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Invalid credentials'
            ]);
    }

    public function test_diff_login_success()
    {
        echo "\n[TEST] test_diff_login_success\n";
        $user = User::factory()->create([
            'email' => 'diff@example.com',
            'password' => Hash::make('password123'),
        ]);
        $data = [
            'email' => 'diff@example.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ];
        $response = $this->postJson('/login', $data);
        dump($response->json());

        $response->assertStatus(200)
            ->assertJsonStructure(['token']);
    }

    public function test_diff_login_user_not_found()
    {
        echo "\n[TEST] test_diff_login_user_not_found\n";
        $data = [
            'email' => 'notfound@example.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ];
        $response = $this->postJson('/login', $data);
        dump($response->json());

        $response->assertStatus(404)
            ->assertJson([
                'error' => 'User not found'
            ]);
    }

    public function test_diff_login_invalid_credentials()
    {
        echo "\n[TEST] test_diff_login_invalid_credentials\n";
        $user = User::factory()->create([
            'email' => 'diffwrong@example.com',
            'password' => Hash::make('password123'),
        ]);
        $data = [
            'email' => 'diffwrong@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ];
        $response = $this->postJson('/login', $data);
        dump($response->json());

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Invalid credentials'
            ]);
    }

    public function test_diff_login_missing_device_name()
    {
        echo "\n[TEST] test_diff_login_missing_device_name\n";
        $user = User::factory()->create([
            'email' => 'nodevice@example.com',
            'password' => Hash::make('password123'),
        ]);
        $data = [
            'email' => 'nodevice@example.com',
            'password' => 'password123',
        ];
        $response = $this->postJson('/login', $data);
        dump($response->json());

        $response->assertStatus(422);
    }

    public function test_logout_success()
    {
        echo "\n[TEST] test_logout_success\n";
        $user = User::factory()->create();
        $this->be($user);
        $response = $this->postJson('/same/logout');
        dump($response->json());

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logged out'
            ]);
    }

    public function test_diff_logout_success()
    {
        echo "\n[TEST] test_diff_logout_success\n";
        $registerData = [
            'name' => 'Logout User',
            'email' => 'logoutuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $this->postJson('/api/register', $registerData);

        $loginData = [
            'email' => 'logoutuser@example.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ];
        $loginResponse = $this->postJson('/login', $loginData);
        $token = $loginResponse->json('token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');
        dump($response->json());

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Token revoked'
            ]);
    }

    public function test_diff_logout_no_token()
    {
        echo "\n[TEST] test_diff_logout_no_token\n";
        $registerData = [
            'name' => 'NoToken User',
            'email' => 'notokenuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $this->postJson('/api/register', $registerData);

        $loginData = [
            'email' => 'notokenuser@example.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ];
        $this->postJson('/login', $loginData);

        $user = User::where('email', 'notokenuser@example.com')->first();
        $response = $this->actingAs($user)->postJson('/api/logout');
        dump($response->json());

        $response->assertStatus(400)
            ->assertJson([
                'error' => 'No current token found'
            ]);
    }
}
