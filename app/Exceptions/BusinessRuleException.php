<?php

namespace App\Exceptions;

use App\Http\Resources\ApiResponseResource;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Thrown when a domain rule is violated (e.g. borrow limit, expired
 * membership). Renders as HTTP 422 with a clear message.
 */
class BusinessRuleException extends Exception
{
    public function render(Request $request): JsonResponse|RedirectResponse|Response
    {
        if ($request->expectsJson()) {
            return (new ApiResponseResource([
                'message' => $this->getMessage(),
            ]))->response()->setStatusCode(422);
        }

        return back()
            ->withErrors(['message' => $this->getMessage()])
            ->withInput();
    }
}
