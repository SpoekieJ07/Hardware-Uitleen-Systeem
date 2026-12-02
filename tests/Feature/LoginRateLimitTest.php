<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

it('blocks login after five failed attempts', function () {
    User::factory()->create(['email' => 'student@example.com']);
    Event::fake([Lockout::class]);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login'), [
            'email' => 'student@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    Event::assertNotDispatched(Lockout::class);

    $this->post(route('login'), [
        'email' => 'student@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    Event::assertDispatched(Lockout::class);
});

it('logs a failed login attempt', function () {
    User::factory()->create(['email' => 'student@example.com']);
    Log::spy();

    $this->post(route('login'), [
        'email' => 'student@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    Log::shouldHaveReceived('warning')->once();
});

it('logs when a user is denied admin access', function () {
    $user = User::factory()->create(['role' => 'user']);
    Log::spy();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    Log::shouldHaveReceived('warning')->once();
});
