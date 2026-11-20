<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_administrator_cannot_open_laboratory_administration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/usuarios')
            ->assertForbidden();
    }
}
