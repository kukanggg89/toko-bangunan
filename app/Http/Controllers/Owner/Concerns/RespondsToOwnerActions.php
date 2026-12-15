<?php

namespace App\Http\Controllers\Owner\Concerns;

use App\Exceptions\OwnerActionException;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsToOwnerActions
{
    protected function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isOwner(), 404);

        return $user;
    }

    protected function ownerAction(Request $request, Closure $action, string $success, ?string $redirectTo = null): JsonResponse|RedirectResponse
    {
        try {
            $result = $action();
        } catch (OwnerActionException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $exception->getMessage()], 422);
            }

            return back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
                ->with('error', $exception->getMessage());
        }

        $data = is_array($result) ? $result : [];
        $message = $data['message'] ?? $success;
        unset($data['message']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message] + $data);
        }

        $target = $data['redirect'] ?? $redirectTo;

        return ($target !== null ? redirect()->to($target) : back())->with('success', $message);
    }
}
