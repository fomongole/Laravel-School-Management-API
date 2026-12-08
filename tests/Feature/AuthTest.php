<?php

use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

// This trait ensures your MySQL database is wiped clean before every single test
uses(RefreshDatabase::class);

describe('Authentication API', function () {
    
    it('can register a new user', function () {
        $payload = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'teacher'
        ];

        // 1. Act: Hit the API endpoint
        $response = $this->postJson('/api/register', $payload);

        // 2. Assert: Check the HTTP response
        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'data' => [
                         'user' => ['id', 'name', 'email', 'role'],
                         'token'
                     ]
                 ]);

        // 3. Assert: Check the database
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'role' => UserRole::TEACHER->value,
        ]);
    });

    it('can login with valid credentials', function () {
        // Arrange: Create a user in the database
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => 'secret123', // The model automatically hashes this
        ]);

        // Act: Hit the login endpoint
        $response = $this->postJson('/api/login', [
            'email' => 'jane@example.com',
            'password' => 'secret123',
        ]);

        // Assert
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'message',
                     'data' => ['user', 'token']
                 ]);
    });

    it('fails to login with invalid credentials', function () {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'jane@example.com',
            'password' => 'WRONG_PASSWORD',
        ]);

        // Assert it returns a 422 Unprocessable Entity and validation error
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    });

    it('can fetch the authenticated user profile', function () {
        // Arrange: Create a user
        $user = User::factory()->create();

        // Act: Hit the /me endpoint acting as this user
        $response = $this->actingAs($user, 'sanctum')
                         ->getJson('/api/me');

        // Assert
        $response->assertStatus(200)
                 ->assertJsonPath('data.email', $user->email);
    });

    it('blocks unauthenticated users from fetching their profile', function () {
        $response = $this->getJson('/api/me');
        
        // Assert: Sanctum middleware blocks it
        $response->assertStatus(401); 
    });
});