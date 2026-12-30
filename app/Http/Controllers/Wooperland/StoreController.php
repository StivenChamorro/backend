<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Children;
use App\Services\WooperlandStoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function __construct(private readonly WooperlandStoreService $store)
    {
    }

    public function index(Request $request, Children $child): JsonResponse
    {
        $this->authorizeChild($request, $child);
        $articles = Article::query()
            ->where('status', 'published')
            ->orderBy('price')
            ->get(['id', 'name', 'description', 'price', 'avatar', 'type']);
        $owned = $child->exchanges()->where('status', 'active')->pluck('article_id')->all();

        return response()->json([
            'diamonds' => $child->diamonds,
            'articles' => $articles->map(fn (Article $article) => [
                'id' => $article->id,
                'name' => $article->name,
                'description' => $article->description,
                'price' => (int) $article->price,
                'avatar' => $article->avatar,
                'type' => $article->type,
                'owned' => in_array($article->id, $owned, true),
                'equipped' => $child->avatar_article_id === $article->id,
            ]),
        ]);
    }

    public function purchase(Request $request, Children $child, Article $article): JsonResponse
    {
        $this->authorizeChild($request, $child);
        abort_unless($article->status === 'published', 404);
        $result = $this->store->purchase($child, $article, $request->header('Idempotency-Key'));
        $exchange = $result['exchange'];
        $created = $result['created'];

        return response()->json([
            'purchase' => [
                'id' => $exchange->id,
                'article_id' => $exchange->article_id,
                'status' => $exchange->status,
                'diamonds_spent' => $exchange->diamonds_spent,
            ],
            'diamonds' => $result['diamonds'],
            'message' => $created ? 'Avatar unlocked.' : 'Avatar already owned.',
        ], $created ? 201 : 200);
    }

    public function refund(Request $request, Children $child, Article $article): JsonResponse
    {
        $this->authorizeChild($request, $child);
        $result = $this->store->refund($child, $article);
        return response()->json([
            'purchase_id' => $result['exchange']->id,
            'status' => $result['exchange']->status,
            'diamonds' => $result['diamonds'],
        ]);
    }

    public function equip(Request $request, Children $child, Article $article): JsonResponse
    {
        $this->authorizeChild($request, $child);
        $equipped = $this->store->equip($child, $article);

        return response()->json(['child' => $equipped]);
    }

    private function authorizeChild(Request $request, Children $child): void
    {
        $this->authorize('view', $child);
    }
}
