<?php

namespace App\Http\Requests\Savings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class CreatePersonalSavingsRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'               => ['required', 'string', 'min:3', 'max:150'],
            'description'         => ['nullable', 'string', 'max:1000'],
            'target_amount'       => ['required', 'numeric', 'min:100', 'max:999999999.99'],
            'currency'            => ['nullable', 'string', 'size:3', Rule::in(['NGN', 'USD', 'GBP', 'EUR'])],
            'frequency'           => ['required', Rule::in(['daily', 'weekly', 'bi_weekly', 'monthly', 'one_time'])],
            'contribution_amount' => ['nullable', 'numeric', 'min:1'],
            'start_date'          => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:today'],
            'target_date'         => ['nullable', 'date', 'date_format:Y-m-d', 'after:start_date'],
            'auto_save'           => ['nullable', 'boolean'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $validator->errors()], 422)
        );
    }
}