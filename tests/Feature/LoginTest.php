<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret-pass'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect('/issues');
        $this->assertAuthenticatedAs($user);
    }
}
