<?php

namespace App\Http\Requests\Invitations;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SendInvitationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'email'   => ['nullable', 'email:rfc', 'max:255'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (empty($this->user_id) && empty($this->email)) {
                $v->errors()->add('user_id', 'Provide either a user_id or an email address.');
            }
        });
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $validator->errors()], 422)
        );
    }
}