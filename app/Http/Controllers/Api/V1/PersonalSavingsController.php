<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Savings\CreatePersonalSavingsRequest;
use App\Http\Requests\Savings\DepositSavingsRequest;
use App\Services\PersonalSavingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PersonalSavingsController extends BaseController
{
    public function __construct(private readonly PersonalSavingsService $service) {}

    
    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->list(auth()->user(), $request->only(['status', 'currency', 'per_page']));
        return $this->paginated($paginator, 'Personal savings retrieved.');
    }

    public function store(CreatePersonalSavingsRequest $request): JsonResponse
    {
        $savings = $this->service->create(auth()->user(), $request->validated());
        return $this->created($savings, 'Savings plan created.');
    }

    
    public function show(string $id): JsonResponse
    {
        $savings = $this->service->findForUser(auth()->user(), $id);
        return $this->success($savings->load('transactions'));
    }

    
    public function update(Request $request, string $id): JsonResponse
    {
        $savings = $this->service->findForUser(auth()->user(), $id);

        try {
            $updated = $this->service->update(auth()->user(), $savings, $request->validate([
                'title'               => ['sometimes', 'string', 'min:3', 'max:150'],
                'description'         => ['nullable', 'string', 'max:1000'],
                'target_amount'       => ['sometimes', 'numeric', 'min:100'],
                'frequency'           => ['sometimes', 'string'],
                'contribution_amount' => ['nullable', 'numeric', 'min:1'],
                'target_date'         => ['nullable', 'date', 'after:today'],
                'auto_save'           => ['nullable', 'boolean'],
            ]));

            return $this->success($updated, 'Savings plan updated.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

    public function destroy(string $id): JsonResponse
    {
        $savings = $this->service->findForUser(auth()->user(), $id);

        try {
            $this->service->delete(auth()->user(), $savings);
            return $this->success(null, 'Savings plan deleted.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

    
    public function deposit(DepositSavingsRequest $request, string $id): JsonResponse
    {
        $savings = $this->service->findForUser(auth()->user(), $id);

        try {
            $transaction = $this->service->deposit(auth()->user(), $savings, $request->validated());
            return $this->created($transaction, 'Deposit successful.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }
}