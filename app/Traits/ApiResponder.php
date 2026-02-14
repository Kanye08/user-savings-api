<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponder
{
    
    protected function success(mixed $data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return response()->json([
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ], $code);
    }

    
    protected function created(mixed $data = null, string $message = 'Created successfully'): JsonResponse
    {
        return $this->success($data, $message, 201);
    }

    
    protected function paginated(mixed $paginator, string $message = 'Success'): JsonResponse
    {
        return response()->json([
            'status'  => 'success',
            'message' => $message,
            'data'    => $paginator->items(),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
            'links' => [
                'next' => $paginator->nextPageUrl(),
                'prev' => $paginator->previousPageUrl(),
            ],
        ]);
    }

    
    protected function badRequest(string $message = 'Bad Request', mixed $errors = null): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
            'errors'  => $errors,
        ], 400);
    }

    
    protected function unauthorized(string $message = 'Unauthorized'): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 401);
    }

    
    protected function forbidden(string $message = 'Forbidden'): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 403);
    }

    
    protected function notFound(string $message = 'Resource not found'): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 404);
    }

    
    protected function validationError(mixed $errors, string $message = 'Validation failed'): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
            'errors'  => $errors,
        ], 422);
    }

    protected function serverError(string $message = 'Internal Server Error'): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 500);
    }
}