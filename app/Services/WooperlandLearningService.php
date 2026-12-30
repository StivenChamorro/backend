<?php

namespace App\Services;

use App\Models\Children;
use App\Models\LearningAttempt;
use App\Models\LearningProgress;
use Illuminate\Support\Facades\DB;

class WooperlandLearningService
{
    public function completeAttempt(LearningAttempt $attempt, Children $child): array
    {
        return DB::transaction(function () use ($attempt, $child) {
            $locked = LearningAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_unless(in_array($locked->status, ['in_progress', 'paused'], true), 409);

            $answers = $locked->answers()->whereNotNull('answer_id')->get();
            abort_unless($answers->count() === 10, 422, 'Answer all 10 questions before completing the level.');

            $elapsed = $locked->elapsed_seconds;
            if ($locked->status === 'in_progress' && $locked->active_since) {
                $elapsed += $locked->active_since->diffInSeconds(now());
            }

            $correct = $answers->where('is_correct', true)->count();
            $bonus = $this->speedBonus($locked->level->difficulty, $elapsed);
            $score = ($correct * 10) + $bonus;
            $locked->forceFill([
                'status' => 'completed',
                'elapsed_seconds' => $elapsed,
                'active_since' => null,
                'correct_answers' => $correct,
                'score' => $score,
                'completed_at' => now(),
            ])->save();

            $progress = LearningProgress::firstOrNew([
                'children_id' => $child->id,
                'level_id' => $locked->level_id,
            ]);
            $firstCompletion = ! $progress->completed_at;
            $diamonds = $firstCompletion
                ? intdiv($score, 10) * config('wooperland.scoring.diamonds_per_ten_points', 1)
                : 0;

            if ($firstCompletion || $score > $progress->best_score) {
                $progress->best_attempt_id = $locked->id;
                $progress->best_score = max($progress->best_score, $score);
            }
            if ($firstCompletion) {
                $progress->completed_at = now();
                $progress->diamonds_awarded = $diamonds;
            }
            $progress->save();

            if ($diamonds > 0) {
                Children::query()->whereKey($child->id)->increment('diamonds', $diamonds);
            }

            return [
                'score' => $score,
                'correct_answers' => $correct,
                'elapsed_seconds' => $elapsed,
                'speed_bonus' => $bonus,
                'diamonds_awarded' => $diamonds,
                'best_score' => $progress->best_score,
                'reward_rule' => 'Diamonds are awarded only on the first completion; later attempts can improve the best score but do not repeat rewards.',
            ];
        });
    }

    private function speedBonus(string $difficulty, int $elapsedSeconds): int
    {
        $tiers = config("wooperland.scoring.speed_bonus.{$difficulty}")
            ?? config('wooperland.scoring.speed_bonus.easy');

        foreach ($tiers as $limit => $points) {
            if ($elapsedSeconds <= $limit) {
                return $points;
            }
        }

        return 10;
    }
}
