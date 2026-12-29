<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;

/** The rules for signing in, and more: a name, a new email and a password of at least 8 characters. */
class RegisterRequest extends LoginRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            // The demo email is refused even if the demo account does not exist yet.
            'email' => ['required', 'string', 'email', 'max:255', Rule::notIn([User::DEMO_EMAIL]), 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'max:72'], // the hashing method reads at most 72 bytes
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.unique' => 'This email already has an account.', 'email.not_in' => 'This email already has an account.'];
    }
}
