<?php

use App\Models\Hardware;
use App\Models\User;
use App\Models\Uitleen;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('does not expose approval exceptions to the user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $hardware = Hardware::create([
        'name' => 'Laptop',
        'total' => 1,
        'price' => 0,
    ]);
    $loan = Uitleen::create([
        'user_id' => $admin->id,
        'hardware_id' => $hardware->id,
        'quantity' => 2,
        'borrower_name' => 'Student',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.pending'))
        ->post(route('admin.pending.approve', $loan))
        ->assertRedirect(route('admin.pending'))
        ->assertSessionHas('error', 'Er ging iets mis bij het goedkeuren van het verzoek.');
});
