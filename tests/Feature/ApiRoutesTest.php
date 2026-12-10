<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The API routes ask for the "cors" middleware by name. That name was not registered, so every
 * API address failed with a server error before doing anything.
 */
class ApiRoutesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_api_sign_in_answers_instead_of_failing(): void
    {
        $this->postJson('/api/login', ['email' => 'nobody' . uniqid() . '@example.com', 'password' => 'wrong-password'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Incorrect credentials'])
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_api_data_needs_a_token(): void
    {
        $this->getJson('/api/eTransactions')
            ->assertUnauthorized()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_api_sign_in_allows_five_tries_a_minute(): void
    {
        $email = 'nobody' . uniqid() . '@example.com';
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong-password'])->assertStatus(422);
        }

        $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong-password'])->assertStatus(429);
    }

    public function test_the_cors_headers_are_set_once(): void
    {
        $response = $this->postJson('/api/login', ['email' => 'nobody' . uniqid() . '@example.com', 'password' => 'wrong-password']);

        $this->assertCount(1, $response->headers->all('access-control-allow-origin'));
    }
}
