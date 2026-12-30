<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Children;
use App\Models\Exchange;
use Illuminate\Support\Facades\DB;

class WooperlandStoreService
{
    public function purchase(Children $child, Article $article, ?string $requestKey): array
    {
        if ($requestKey !== null) {
            abort_unless(strlen($requestKey) <= 128 && preg_match('/^[A-Za-z0-9._:-]+$/', $requestKey), 422);
        }

        [$exchange, $created] = DB::transaction(function () use ($child, $article, $requestKey) {
            $lockedChild = Children::query()->lockForUpdate()->findOrFail($child->id);
            $lockedArticle = Article::query()->lockForUpdate()->findOrFail($article->id);
            abort_unless($lockedArticle->status === 'published', 404);

            if ($requestKey) {
                $prior = Exchange::query()->where('request_key', $requestKey)->first();
                if ($prior) {
                    abort_unless(
                        $prior->children_id === $lockedChild->id && $prior->article_id === $lockedArticle->id,
                        409,
                        'This idempotency key was already used for another purchase.'
                    );

                    return [$prior, false];
                }
            }

            $existing = $lockedChild->exchanges()
                ->where('article_id', $lockedArticle->id)
                ->where('status', 'active')
                ->first();
            if ($existing) {
                return [$existing, false];
            }

            $cost = (int) $lockedArticle->price;
            abort_if($lockedChild->diamonds < $cost, 422, 'Not enough diamonds. Play a level to earn more.');
            $lockedChild->decrement('diamonds', $cost);

            $exchange = new Exchange();
            $exchange->forceFill([
                'children_id' => $lockedChild->id,
                'article_id' => $lockedArticle->id,
                'description' => 'Avatar purchase',
                'diamonds_spent' => $cost,
                'status' => 'active',
                'request_key' => $requestKey,
            ])->save();

            return [$exchange, true];
        });

        return [
            'exchange' => $exchange,
            'created' => $created,
            'diamonds' => $child->fresh()->diamonds,
        ];
    }

    public function refund(Children $child, Article $article): array
    {
        [$exchange, $diamonds] = DB::transaction(function () use ($child, $article) {
            $lockedChild = Children::query()->lockForUpdate()->findOrFail($child->id);
            $exchangeQuery = Exchange::query()
                ->where('children_id', $lockedChild->id)
                ->where('article_id', $article->id);
            $exchange = (clone $exchangeQuery)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();
            if (! $exchange) {
                $exchange = $exchangeQuery
                    ->where('status', 'refunded')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            if ($exchange->status === 'active') {
                $lockedChild->increment('diamonds', $exchange->diamonds_spent);
                $exchange->forceFill([
                    'status' => 'refunded',
                    'refunded_at' => now(),
                ])->save();
                if ($lockedChild->avatar_article_id === $article->id) {
                    $lockedChild->update(['avatar' => null, 'avatar_article_id' => null]);
                }
            }

            return [$exchange, $lockedChild->fresh()->diamonds];
        });

        return ['exchange' => $exchange, 'diamonds' => $diamonds];
    }

    public function equip(Children $child, Article $article): array
    {
        return DB::transaction(function () use ($child, $article) {
            $lockedChild = Children::query()->lockForUpdate()->findOrFail($child->id);
            $lockedArticle = Article::query()->lockForUpdate()->findOrFail($article->id);
            abort_unless($lockedArticle->status === 'published', 404);
            $owned = $lockedChild->exchanges()
                ->where('article_id', $lockedArticle->id)
                ->where('status', 'active')
                ->exists();
            abort_unless($owned, 403, 'Purchase this avatar before equipping it.');

            $lockedChild->update([
                'avatar' => $lockedArticle->avatar,
                'avatar_article_id' => $lockedArticle->id,
            ]);

            return $lockedChild->fresh()->only(['id', 'nickname', 'avatar', 'diamonds']);
        });
    }
}
