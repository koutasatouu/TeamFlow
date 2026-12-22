<?php

namespace Tests\Feature;

use Tests\TestCase;

class UnauthenticatedTest extends TestCase
{
    public function test_no_token_without_accept_header_returns_401_json(): void
    {
        $this->get('/api/projects')
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_no_token_with_accept_header_returns_401_json(): void
    {
        $this->getJson('/api/projects')
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_malformed_token_without_accept_header_returns_401_json(): void
    {
        $this->get('/api/projects', ['Authorization' => 'Bearer bukan.token.valid'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }
}
