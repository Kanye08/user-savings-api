<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Savings\CreateGroupSavingsRequest;
use App\Http\Requests\Savings\DepositSavingsRequest;
use App\Services\GroupSavingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GroupSavingsController extends BaseController
{
    public function __construct(private readonly GroupSavingsService $service) {}

   
    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->listPublic($request->only(['status', 'per_page']));
        return $this->paginated($paginator);
    }

    
    public function mine(Request $request): JsonResponse
    {
        $paginator = $this->service->listForUser(auth()->user(), $request->only(['status', 'per_page']));
        return $this->paginated($paginator, 'Your group savings retrieved.');
    }

    public function memberships(): JsonResponse
    {
        $paginator = $this->service->listMemberships(auth()->user());
        return $this->paginated($paginator, 'Group memberships retrieved.');
    }
    public function store(CreateGroupSavingsRequest $request): JsonResponse
    {
        $group = $this->service->create(auth()->user(), $request->validated());
        return $this->created($group, 'Group savings created.');
    }

    
    public function show(string $id): JsonResponse
    {
        $group = $this->service->findOrFail($id);
        return $this->success($group);
    }

   
    public function update(Request $request, string $id): JsonResponse
    {
        $group = $this->service->findOrFail($id);

        try {
            $updated = $this->service->update(auth()->user(), $group, $request->validate([
                'title'       => ['sometimes', 'string', 'min:3', 'max:150'],
                'description' => ['nullable', 'string', 'max:1000'],
                'target_date' => ['nullable', 'date', 'after:today'],
                'is_private'  => ['nullable', 'boolean'],
                'status'      => ['sometimes', 'string', 'in:active,paused,cancelled'],
            ]));

            return $this->success($updated, 'Group savings updated.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

    
    public function destroy(string $id): JsonResponse
    {
        $group = $this->service->findOrFail($id);

        try {
            $this->service->delete(auth()->user(), $group);
            return $this->success(null, 'Group savings deleted.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

   
    public function contribute(DepositSavingsRequest $request, string $id): JsonResponse
    {
        $group = $this->service->findOrFail($id);

        try {
            $tx = $this->service->contribute(auth()->user(), $group, $request->validated());
            return $this->created($tx, 'Contribution recorded.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

    
    public function removeMember(string $id, string $memberId): JsonResponse
    {
        $group = $this->service->findOrFail($id);

        try {
            $this->service->removeMember(auth()->user(), $group, $memberId);
            return $this->success(null, 'Member removed.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }
}