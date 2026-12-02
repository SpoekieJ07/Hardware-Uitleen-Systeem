<?php

use App\Support\EmailAddress;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_hash', 64)->nullable();
            $table->dropUnique('users_email_unique');
            $table->text('name')->change();
            $table->text('email')->change();
        });
        Schema::table('uitleen', function (Blueprint $table) {
            $table->text('borrower_name')->nullable()->change();
        });

        DB::table('users')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                $email = EmailAddress::normalize($user->email);

                DB::table('users')->where('id', $user->id)->update([
                    'name' => Crypt::encryptString($user->name),
                    'email' => Crypt::encryptString($email),
                    'email_hash' => EmailAddress::lookupHash($email),
                ]);
            }
        });

        DB::table('uitleen')->whereNotNull('borrower_name')->orderBy('id')->chunkById(100, function ($loans) {
            foreach ($loans as $loan) {
                DB::table('uitleen')->where('id', $loan->id)->update([
                    'borrower_name' => Crypt::encryptString($loan->borrower_name),
                ]);
            }
        });

        // Existing reset tokens are keyed by plaintext email and cannot be reused.
        DB::table('password_reset_tokens')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->string('email_hash', 64)->nullable(false)->change();
            $table->unique('email_hash');
        });
    }

    public function down(): void
    {
        DB::table('users')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'name' => Crypt::decryptString($user->name),
                    'email' => Crypt::decryptString($user->email),
                ]);
            }
        });
        DB::table('uitleen')->whereNotNull('borrower_name')->orderBy('id')->chunkById(100, function ($loans) {
            foreach ($loans as $loan) {
                DB::table('uitleen')->where('id', $loan->id)->update([
                    'borrower_name' => Crypt::decryptString($loan->borrower_name),
                ]);
            }
        });

        DB::table('password_reset_tokens')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_hash_unique');
            $table->dropColumn('email_hash');
            $table->string('name')->change();
            $table->string('email')->change();
            $table->unique('email');
        });
        Schema::table('uitleen', function (Blueprint $table) {
            $table->string('borrower_name')->nullable()->change();
        });
    }
};
