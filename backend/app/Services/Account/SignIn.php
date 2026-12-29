<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/** Starts and ends the signed-in session. */
class SignIn
{
    /** Creates an account and signs it in. The User model hashes the password. */
    public function register(array $data): User
    {
        return $this->start(User::create($data));
    }

    /** Returns null when the email or the password is wrong. */
    public function withPassword(string $email, string $password): ?User
    {
        if (! Auth::validate(['email' => $email, 'password' => $password])) {
            return null;
        }

        return $this->start(User::firstWhere('email', $email));
    }

    /** Returns null when the demo account has not been created yet. */
    public function asDemo(): ?User
    {
        $user = User::firstWhere('email', User::DEMO_EMAIL);

        return $user ? $this->start($user) : null;
    }

    public function end(): void
    {
        Auth::logout();
        Session::invalidate(); // deletes the old session and makes a new, empty one
        Session::regenerateToken();
    }

    private function start(User $user): User
    {
        Auth::login($user);
        // A new session id: if someone knew the old one, it is worthless now. The old session is deleted.
        Session::regenerate(destroy: true);

        return $user;
    }
}
