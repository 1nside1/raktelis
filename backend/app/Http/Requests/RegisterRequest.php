<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\Account\SignIn;
use Closure;
use Illuminate\Validation\Rule;

/** The rules for signing in, and more: a name, a new email and a password of at least 8 characters. */
class RegisterRequest extends LoginRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', self::CLEAN_TEXT, 'max:50'],
            // The demo email is refused even if the demo account does not exist yet.
            'email' => ['required', 'string', self::CLEAN_TEXT, 'email', 'max:255', Rule::notIn([User::DEMO_EMAIL]), 'unique:users'],
            'password' => ['required', 'string', self::CLEAN_TEXT, 'min:8', $this->atMost72Bytes(...)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.unique' => SignIn::EMAIL_TAKEN, 'email.not_in' => SignIn::EMAIL_TAKEN];
    }

    /** The hashing method ignores everything after 72 bytes. "max:72" would count letters, and "€" has 3 bytes. */
    private function atMost72Bytes(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > 72) {
            $fail('The password is too long. Letters such as ą or € count as 2 or 3 of the 72.');
        }
    }
}
