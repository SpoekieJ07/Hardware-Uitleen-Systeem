<?php

namespace App\Models;

use App\Support\EmailAddress;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;

class User extends Authenticatable
{

    use HasFactory, Notifiable;


    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];


    protected $hidden = [
        'password',
        'remember_token',
        'email_hash',
    ];


    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'name' => 'encrypted',
            'password' => 'hashed',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Crypt::decryptString($value),
            set: fn (string $value) => [
                'email' => Crypt::encryptString(EmailAddress::normalize($value)),
                'email_hash' => EmailAddress::lookupHash($value),
            ],
        );
    }

    public function getEmailForPasswordReset(): string
    {
        return EmailAddress::lookupHash($this->email);
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isUser(): bool
    {
        return $this->hasRole('user');
    }

    public function isDeveloper(): bool
    {
        return $this->hasRole('developer');
    }

    public function isOwner(): bool
    {
        return $this->hasRole('owner');
    }
    public function loanRequests()
    {
        return $this->hasMany(LoanRequest::class);
    }
}
