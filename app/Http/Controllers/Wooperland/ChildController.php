<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wooperland\ChildProfileRequest;
use App\Models\Children;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $children = Children::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('id')
            ->get(['id', 'nickname', 'avatar', 'about', 'diamonds']);

        return response()->json(['data' => $children]);
    }

    public function store(ChildProfileRequest $request): JsonResponse
    {
        $child = $request->user()->children()->create($request->validated() + [
            'relation' => 'child',
        ]);

        return response()->json([
            'data' => $child->only(['id', 'nickname', 'avatar', 'about', 'diamonds']),
        ], 201);
    }

    public function show(Request $request, Children $child): JsonResponse
    {
        $this->authorize('view', $child);

        return response()->json(['data' => $child->only(['id', 'nickname', 'avatar', 'about', 'diamonds'])]);
    }

    public function update(ChildProfileRequest $request, Children $child): JsonResponse
    {
        $this->authorize('update', $child);
        $child->update($request->validated());

        return response()->json(['data' => $child->only(['id', 'nickname', 'avatar', 'about', 'diamonds'])]);
    }

    public function destroy(Request $request, Children $child): JsonResponse
    {
        $this->authorize('delete', $child);
        $child->delete();

        return response()->json(['message' => 'Child profile deleted.']);
    }

    public function select(Request $request, Children $child): JsonResponse
    {
        $this->authorize('view', $child);
        $request->session()->put('selected_child_id', $child->id);

        return response()->json(['selected_child_id' => $child->id]);
    }

    public function summary(Request $request, Children $child): JsonResponse
    {
        $this->authorize('view', $child);

        $progress = $child->attempts()
            ->selectRaw('COUNT(*) as attempts, COALESCE(SUM(elapsed_seconds), 0) as play_seconds')
            ->first();
        $activeSeconds = $child->attempts()
            ->whereNotNull('active_since')
            ->get(['active_since'])
            ->sum(fn ($attempt) => max(0, $attempt->active_since->diffInSeconds(now())));
        $bestScores = \App\Models\LearningProgress::query()
            ->where('children_id', $child->id)
            ->with('level:id,name,topic_id', 'level.topic:id,name')
            ->get(['id', 'level_id', 'best_score', 'completed_at'])
            ->map(fn ($row) => [
                'level' => $row->level->name,
                'topic' => $row->level->topic->name,
                'best_score' => $row->best_score,
                'completed_at' => $row->completed_at,
            ]);

        return response()->json([
            'child' => $child->only(['id', 'nickname', 'avatar', 'diamonds']),
            'attempts' => (int) $progress->attempts,
            'play_seconds' => (int) $progress->play_seconds + (int) $activeSeconds,
            'levels_completed' => $bestScores->whereNotNull('completed_at')->count(),
            'levels' => $bestScores,
        ]);
    }

}
