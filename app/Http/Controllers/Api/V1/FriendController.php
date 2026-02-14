<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Friends\SendFriendRequestRequest;
use App\Services\FriendshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FriendController extends BaseController
{
    public function __construct(private readonly FriendshipService $service) {}

   
    public function index(): JsonResponse
    {
        $friends = $this->service->listFriends(auth()->user());
        return $this->paginated($friends, 'Friends retrieved.');
    }

    public function pending(): JsonResponse
    {
        $requests = $this->service->pendingRequests(auth()->user());
        return $this->paginated($requests, 'Pending requests retrieved.');
    }

    public function sendRequest(SendFriendRequestRequest $request): JsonResponse
    {
        try {
            $friendship = $this->service->sendRequest(auth()->user(), $request->input('user_id'));
            return $this->created($friendship, 'Friend request sent.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }

   
    public function respond(Request $request, string $friendshipId): JsonResponse
    {
        $data = $request->validate(['response' => ['required', 'in:accepted,declined']]);

        try {
            $friendship = $this->service->respondToRequest(auth()->user(), $friendshipId, $data['response']);
            return $this->success($friendship, 'Request ' . $data['response'] . '.');
        } catch (\Exception $e) {
            return $this->notFound();
        }
    }


    public function destroy(string $friendId): JsonResponse
    {
        try {
            $this->service->removeFriend(auth()->user(), $friendId);
            return $this->success(null, 'Friend removed.');
        } catch (\Exception $e) {
            return $this->notFound();
        }
    }
}