<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\Account\SignIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Who is signed in. A guest is a normal answer, not an error. */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user() ? new UserResource($request->user()) : null]);
    }

    public function register(RegisterRequest $request, SignIn $signIn): UserResource
    {
        return new UserResource($signIn->register($request->validated()));
    }

    public function login(LoginRequest $request, SignIn $signIn): UserResource
    {
        // The same message for both cases, so it does not tell whether the email has an account.
        return new UserResource($signIn->withPassword($request->validated('email'), $request->validated('password'))
            ?? throw ValidationException::withMessages(['password' => 'Wrong email or password.']));
    }

    public function demo(SignIn $signIn): UserResource
    {
        return new UserResource($signIn->asDemo() ?? abort(503, 'The demo account is not ready yet.'));
    }

    public function logout(SignIn $signIn): JsonResponse
    {
        $signIn->end();

        return response()->json(['data' => null]);
    }
}
