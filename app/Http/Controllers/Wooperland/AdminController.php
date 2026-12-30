<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use App\Models\Children;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function users(): JsonResponse
    {
        return response()->json([
            'data' => User::query()
                ->select(['id', 'name', 'last_name', 'email', 'role', 'status', 'created_at'])
                ->orderBy('name')
                ->paginate(50),
        ]);
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        abort_if($user->hasRole('admin'), 403, 'Administrator roles cannot be changed through this endpoint.');
        $data = $request->validate(['role' => ['required', Rule::in(['parent', 'content_editor'])]]);
        $user->forceFill(['role' => $data['role']])->save();

        return response()->json(['id' => $user->id, 'role' => $user->role]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        abort_if($user->hasRole('admin'), 403, 'Administrator accounts cannot be suspended here.');
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $user->forceFill(['status' => $data['status']])->save();

        return response()->json(['id' => $user->id, 'status' => $user->status]);
    }

    public function deleteUser(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id || $user->hasRole('admin'), 403);
        $user->delete();

        return response()->json(['message' => 'Account deleted.']);
    }

    public function children(): JsonResponse
    {
        return response()->json([
            'data' => Children::query()
                ->select(['id', 'user_id', 'nickname', 'avatar', 'about', 'diamonds', 'created_at'])
                ->with('user:id,name,last_name,email')
                ->orderBy('id')
                ->paginate(50),
        ]);
    }

    public function deleteChild(Children $child): JsonResponse
    {
        $child->delete();

        return response()->json(['message' => 'Child profile deleted.']);
    }
}
