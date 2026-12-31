<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable'],
            'email' => ['nullable'],
            'role_id' => ['nullable'],
            'photo' => ['nullable'],
            'password' => ['nullable'],
        ];
    }
}
