<?php

use App\Models\User;
use App\Models\Hardware;
use App\Models\Uitleen;
use App\Support\EmailAddress;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('encrypts account emails and supports password resets', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'student@example.com']);

    $storedEmail = DB::table('users')->where('id', $user->id)->value('email');

    expect($storedEmail)->not->toBe('student@example.com');
    expect($user->fresh()->email)->toBe('student@example.com');
    expect(DB::table('users')->where('id', $user->id)->value('name'))->not->toBe($user->name);

    $hardware = Hardware::create([
        'name' => 'Laptop',
        'total' => 1,
        'price' => 0,
    ]);
    $loan = Uitleen::create([
        'user_id' => $user->id,
        'hardware_id' => $hardware->id,
        'quantity' => 1,
        'borrower_name' => 'Student',
        'status' => 'pending',
    ]);

    expect(DB::table('uitleen')->where('id', $loan->id)->value('borrower_name'))->not->toBe('Student');
    expect($loan->fresh()->borrower_name)->toBe('Student');

    $this->post(route('password.email'), ['email' => 'student@example.com'])
        ->assertRedirect();

    Notification::assertSentTo($user, ResetPassword::class);
    $notification = Notification::sent($user, ResetPassword::class)->first();

    expect(DB::table('password_reset_tokens')->value('email'))
        ->toBe(EmailAddress::lookupHash('student@example.com'));

    $this->post(route('password.store'), [
        'email' => 'student@example.com',
        'token' => $notification->token,
        'password' => 'New-password-123',
        'password_confirmation' => 'New-password-123',
    ])->assertRedirect(route('login'));

    $this->post(route('login'), [
        'email' => 'student@example.com',
        'password' => 'New-password-123',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($user);
});

it('rejects duplicate encrypted email addresses at registration', function () {
    User::factory()->create(['email' => 'student@example.com']);

    $this->post(route('register'), [
        'name' => 'Another Student',
        'email' => 'student@example.com',
        'password' => 'Strong-password-123',
        'password_confirmation' => 'Strong-password-123',
    ])->assertSessionHasErrors('email');

    expect(User::count())->toBe(1);
});

it('encrypts existing email addresses during migration', function () {
    $defaultConnection = config('database.default');
    config([
        'database.connections.email_migration_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'database.default' => 'email_migration_test',
    ]);
    DB::purge('email_migration_test');

    try {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
        });
        Schema::create('uitleen', function (Blueprint $table) {
            $table->id();
            $table->string('borrower_name')->nullable();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
        });
        DB::table('users')->insert(['name' => 'Student', 'email' => 'student@example.com']);
        DB::table('uitleen')->insert(['borrower_name' => 'Student']);
        DB::table('password_reset_tokens')->insert([
            'email' => 'student@example.com',
            'token' => 'old-token',
        ]);

        $migration = require base_path('database/migrations/2026_12_02_120000_encrypt_personal_data.php');
        $migration->up();

        $storedUser = DB::table('users')->first();
        expect(Crypt::decryptString($storedUser->name))->toBe('Student');
        expect(Crypt::decryptString($storedUser->email))->toBe('student@example.com');
        expect($storedUser->email_hash)->toBe(EmailAddress::lookupHash('student@example.com'));
        expect(Crypt::decryptString(DB::table('uitleen')->value('borrower_name')))->toBe('Student');
        expect(DB::table('password_reset_tokens')->count())->toBe(0);

        $migration->down();
        $rolledBackUser = DB::table('users')->first();
        expect($rolledBackUser->name)->toBe('Student');
        expect($rolledBackUser->email)->toBe('student@example.com');
        expect(DB::table('uitleen')->value('borrower_name'))->toBe('Student');
        expect(Schema::hasColumn('users', 'email_hash'))->toBeFalse();
    } finally {
        config(['database.default' => $defaultConnection]);
        DB::purge('email_migration_test');
    }
});
