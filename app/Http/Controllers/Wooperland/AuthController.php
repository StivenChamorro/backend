<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'terms_accepted' => ['accepted'],
        ]);

        $user = \App\Models\User::create([
            'name' => $data['name'],
            'last_name' => $data['last_name'],
            'email' => mb_strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => 'parent',
            'terms_accepted_at' => now(),
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['user' => $user], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = mb_strtolower($credentials['email']);

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return response()->json(['message' => 'The provided credentials are incorrect.'], 422);
        }
        if ($request->user()->status !== 'active') {
            Auth::guard('web')->logout();

            return response()->json(['message' => 'This account is suspended. Contact an administrator.'], 403);
        }

        $request->session()->regenerate();
        $request->session()->put('parent_unlocked', false);

        return response()->json(['user' => $request->user()]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
            'has_parent_pin' => (bool) $request->user()->parent_pin_hash,
            'parent_unlocked' => $request->user()->hasRole('admin')
                || (bool) $request->session()->get('parent_unlocked', false),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Signed out.']);
    }

    public function unlockParent(Request $request): JsonResponse
    {
        $data = $request->validate(['pin' => ['required', 'digits:6']]);
        $user = $request->user();

        abort_unless($user->hasRole('parent', 'admin'), 403);
        abort_if(! $user->parent_pin_hash, 422, 'Set a parent PIN before unlocking this area.');

        if (! Hash::check($data['pin'], $user->parent_pin_hash)) {
            return response()->json(['message' => 'The PIN is incorrect.'], 422);
        }

        $request->session()->put('parent_unlocked', true);
        $request->session()->regenerate();

        return response()->json(['unlocked' => true]);
    }

    public function setParentPin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'pin' => ['required', 'digits:6'],
            'pin_confirmation' => ['required', 'same:pin'],
        ]);

        $request->user()->forceFill(['parent_pin_hash' => Hash::make($data['pin'])])->save();
        $request->session()->put('parent_unlocked', true);

        return response()->json(['message' => 'Parent PIN updated.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        abort_unless(app(\App\Services\GmailApiMailer::class)->isConfigured(), 503, 'Gmail API is not configured for password recovery.');
        $data = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => mb_strtolower($data['email'])]);

        return response()->json(['message' => 'If the account exists, a reset link has been sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $data['email'] = mb_strtolower($data['email']);
        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], 422);
        }

        return response()->json(['message' => 'Password updated.']);
    }
}
