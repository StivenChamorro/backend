<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wooperland\ContentRequest;
use App\Models\User;
use App\Services\WooperlandContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function __construct(private readonly WooperlandContentService $content)
    {
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json([
            'data' => $this->content->list($request->user(), $resource),
        ]);
    }

    public function store(ContentRequest $request, string $resource): JsonResponse
    {
        $record = $this->content->create($request->user(), $resource, $request->validated());

        return response()->json(['data' => $record], 201);
    }

    public function update(ContentRequest $request, string $resource, int $id): JsonResponse
    {
        $record = $this->content->update($request->user(), $resource, $id, $request->validated());

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, string $resource, int $id): JsonResponse
    {
        $this->content->delete($request->user(), $resource, $id);

        return response()->json(['message' => 'Content deleted.']);
    }

    public function publish(Request $request, string $resource, int $id): JsonResponse
    {
        abort_unless($request->user() instanceof User && $request->user()->hasRole('admin'), 403);
        $record = $this->content->publish($request->user(), $resource, $id);

        return response()->json(['data' => $record]);
    }
}
