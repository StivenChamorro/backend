<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wooperland\LearningAnswerRequest;
use App\Http\Requests\Wooperland\LearningHintRequest;
use App\Models\Children;
use App\Models\LearningAttempt;
use App\Models\LearningAttemptAnswer;
use App\Models\LearningProgress;
use App\Models\Level;
use App\Models\Topic;
use App\Services\WooperlandLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LearningController extends Controller
{
    public function __construct(private readonly WooperlandLearningService $learning)
    {
    }

    public function topics(Request $request, Children $child): JsonResponse
    {
        $this->authorizeChild($request, $child);
        $topics = Topic::query()
            ->where('status', 'published')
            ->with(['levels' => fn ($query) => $query
                ->where('status', 'published')
                ->orderBy('sequence')])
            ->orderBy('name')
            ->get();

        $progress = LearningProgress::query()
            ->where('children_id', $child->id)
            ->get()
            ->keyBy('level_id');

        return response()->json([
            'data' => $topics->map(fn (Topic $topic) => [
                'id' => $topic->id,
                'name' => $topic->name,
                'description' => $topic->description,
                'image' => $topic->image,
                'levels' => $this->levelsWithProgress($topic, $progress),
            ]),
        ]);
    }

    public function start(Request $request, Children $child, Level $level): JsonResponse
    {
        $this->authorizeChild($request, $child);
        abort_unless($level->status === 'published' && $level->topic->status === 'published', 404);
        $previousLevelIds = Level::query()
            ->where('topic_id', $level->topic_id)
            ->where('sequence', '<', $level->sequence)
            ->pluck('id');
        if ($previousLevelIds->isNotEmpty()) {
            $completedPreviousCount = LearningProgress::query()
                ->where('children_id', $child->id)
                ->whereIn('level_id', $previousLevelIds)
                ->whereNotNull('completed_at')
                ->count();
            abort_unless($completedPreviousCount === $previousLevelIds->count(), 423, 'Complete the previous levels first.');
        }

        $questions = $level->questions()
            ->where('status', 'published')
            ->with('answers:id,question_id,answer')
            ->orderBy('id')
            ->get();
        if ($questions->count() !== 10 || $questions->contains(
            fn ($question) => $question->answers->count() !== 4
                || count($question->clues ?? []) !== 5
                || ! $question->answers->contains('answer', $question->correct_answer)
        )) {
            throw ValidationException::withMessages([
                'level' => 'This level must have 10 questions, four choices per question, and five hints per question.',
            ]);
        }

        $attempt = LearningAttempt::create([
            'children_id' => $child->id,
            'level_id' => $level->id,
            'status' => 'in_progress',
            'active_since' => now(),
        ]);

        return response()->json([
            'attempt_id' => $attempt->id,
            'level' => ['id' => $level->id, 'name' => $level->name, 'difficulty' => $level->difficulty],
            'questions' => $questions->map(fn ($question) => [
                'id' => $question->id,
                'text' => $question->question,
                'choices' => $question->answers->map(fn ($answer) => [
                    'id' => $answer->id,
                    'text' => $answer->answer,
                ]),
                'hint_count' => 5,
            ]),
            'scoring' => config('wooperland.scoring'),
        ], 201);
    }

    public function pause(Request $request, Children $child, LearningAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $child, $attempt);
        abort_unless($attempt->status === 'in_progress', 409, 'Only an active attempt can be paused.');

        $attempt->elapsed_seconds += $attempt->active_since->diffInSeconds(now());
        $attempt->active_since = null;
        $attempt->status = 'paused';
        $attempt->save();

        return response()->json(['status' => $attempt->status, 'elapsed_seconds' => $attempt->elapsed_seconds]);
    }

    public function resume(Request $request, Children $child, LearningAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $child, $attempt);
        abort_unless($attempt->status === 'paused', 409, 'Only a paused attempt can be resumed.');

        $attempt->active_since = now();
        $attempt->status = 'in_progress';
        $attempt->save();

        return response()->json(['status' => $attempt->status, 'elapsed_seconds' => $attempt->elapsed_seconds]);
    }

    public function hint(LearningHintRequest $request, Children $child, LearningAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $child, $attempt);
        abort_unless($attempt->status === 'in_progress', 409);
        $data = $request->validated();
        $question = $attempt->level->questions()->findOrFail($data['question_id']);
        $answer = LearningAttemptAnswer::firstOrCreate(
            ['learning_attempt_id' => $attempt->id, 'question_id' => $question->id],
            ['is_correct' => null]
        );
        abort_if($answer->answer_id, 409, 'This question has already been answered.');
        abort_if($answer->hints_used >= 5, 422, 'All hints have already been used.');

        $clues = $question->clues;
        $hint = $clues[$answer->hints_used];
        $answer->increment('hints_used');

        return response()->json(['hint' => $hint, 'hints_used' => $answer->hints_used]);
    }

    public function answer(LearningAnswerRequest $request, Children $child, LearningAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $child, $attempt);
        abort_unless($attempt->status === 'in_progress', 409);
        $data = $request->validated();
        $question = $attempt->level->questions()->findOrFail($data['question_id']);
        $answer = $question->answers()->findOrFail($data['answer_id']);

        return DB::transaction(function () use ($attempt, $question, $answer) {
            $attemptAnswer = LearningAttemptAnswer::firstOrNew([
                'learning_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ]);
            abort_if($attemptAnswer->answer_id, 409, 'This question has already been answered.');

            $isCorrect = mb_strtolower(trim($question->correct_answer))
                === mb_strtolower(trim($answer->answer));
            $attemptAnswer->answer_id = $answer->id;
            $attemptAnswer->is_correct = $isCorrect;
            $attemptAnswer->save();

            return response()->json([
                'is_correct' => $isCorrect,
                'correct_answer' => $question->correct_answer,
                'explanation' => $question->explanation,
                'answered_count' => $attempt->answers()->whereNotNull('answer_id')->count(),
            ]);
        });
    }

    public function complete(Request $request, Children $child, LearningAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $child, $attempt);

        return response()->json($this->learning->completeAttempt($attempt, $child));
    }

    private function authorizeChild(Request $request, Children $child): void
    {
        $this->authorize('view', $child);
    }

    private function authorizeAttempt(Request $request, Children $child, LearningAttempt $attempt): void
    {
        $this->authorizeChild($request, $child);
        abort_unless($attempt->children_id === $child->id, 404);
    }

    private function levelsWithProgress(Topic $topic, $progress)
    {
        $previousLevelsCompleted = true;

        return $topic->levels->map(function (Level $level) use ($progress, &$previousLevelsCompleted) {
            $completed = $progress->has($level->id);
            $data = [
                'id' => $level->id,
                'name' => $level->name,
                'sequence' => $level->sequence,
                'difficulty' => $level->difficulty,
                'completed' => $completed,
                'unlocked' => $previousLevelsCompleted,
                'best_score' => $progress->get($level->id)?->best_score ?? 0,
            ];
            $previousLevelsCompleted = $previousLevelsCompleted && $completed;

            return $data;
        });
    }
}
