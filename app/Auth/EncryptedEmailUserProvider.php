<?php

namespace App\Auth;

use App\Support\EmailAddress;
use Illuminate\Auth\EloquentUserProvider;

class EncryptedEmailUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials)
    {
        if (isset($credentials['email'])) {
            $credentials['email_hash'] = EmailAddress::lookupHash($credentials['email']);
            unset($credentials['email']);
        }

        return parent::retrieveByCredentials($credentials);
    }
}
