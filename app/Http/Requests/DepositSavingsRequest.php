<?php

namespace App\Http\Requests\Savings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DepositSavingsRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'amount'          => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'payment_channel' => ['nullable', 'string', 'max:50'],
            'note'            => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $validator->errors()], 422)
        );
    }
}