<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SuggestRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'max:'.ProductListRequest::MAX_SEARCH_LENGTH]];
    }
}
