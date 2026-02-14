<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Invitations\SendInvitationRequest;
use App\Services\GroupSavingsService;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InvitationController extends BaseController
{
    public function __construct(
        private readonly InvitationService   $invitationService,
        private readonly GroupSavingsService $groupService,
    ) {}

    
    public function index(): JsonResponse
    {
        $invitations = $this->invitationService->listReceived(auth()->user());
        return $this->paginated($invitations, 'Invitations retrieved.');
    }

    public function send(SendInvitationRequest $request, string $groupId): JsonResponse
    {
        $group = $this->groupService->findOrFail($groupId);

        try {
            $invitation = $this->invitationService->sendInvitation(auth()->user(), $group, $request->validated());
            return $this->created($invitation, 'Invitation sent.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }


    public function respond(Request $request, string $token): JsonResponse
    {
        $data = $request->validate(['response' => ['required', 'in:accepted,declined']]);

        try {
            $invitation = $this->invitationService->respond(auth()->user(), $token, $data['response']);
            return $this->success($invitation, 'Invitation ' . $data['response'] . '.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

   
    public function cancel(string $id): JsonResponse
    {
        try {
            $this->invitationService->cancel(auth()->user(), $id);
            return $this->success(null, 'Invitation cancelled.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }
}