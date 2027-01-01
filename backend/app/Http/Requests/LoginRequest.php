<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    /** No control characters, such as a null byte. Broken UTF-8 does not match either. */
    protected const CLEAN_TEXT = 'regex:/\A\P{Cc}*\z/u';

    /**
     * Emails are stored in lowercase, so "Jonas@..." must find "jonas@...". Broken UTF-8 stays as it is, because
     * Str::lower() would turn it into "?", and the rules below could not see it any more.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->email) && mb_check_encoding($this->email, 'UTF-8')) {
            $this->merge(['email' => Str::lower($this->email)]);
        }
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', self::CLEAN_TEXT, 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }
}
