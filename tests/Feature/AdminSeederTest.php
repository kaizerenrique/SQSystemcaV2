<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\Rolespermisosadmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_uses_configured_credentials_and_creates_lab_phone(): void
    {
        config([
            'seeding.admin.email' => 'admin@example.test',
            'seeding.admin.password' => 'a-strong-initial-password',
        ]);

        $this->seed(Rolespermisosadmin::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('a-strong-initial-password', $admin->password));
        $this->assertTrue($admin->hasRole('Administrador'));
        $this->assertDatabaseHas('phones', [
            'laboratorio_id' => $admin->laboratorio->id,
        ]);
    }
}
