<?php

use App\Models\Hardware;
use App\Models\User;
use App\Models\Uitleen;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('neutralizes spreadsheet formulas in exported borrower names', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();
    $hardware = Hardware::create([
        'name' => 'Laptop',
        'total' => 1,
        'price' => 0,
    ]);

    Uitleen::create([
        'user_id' => $user->id,
        'hardware_id' => $hardware->id,
        'quantity' => 1,
        'borrower_name' => '=1+1',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.export.history'))
        ->assertOk();

    $lines = preg_split('/\r\n|\n|\r/', trim($response->streamedContent()));
    $row = str_getcsv($lines[1], ';');

    self::assertDoesNotMatchRegularExpression('/^[=+\-@]/', $row[2]);
});
