<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Article;
use App\Models\LearningAttempt;
use App\Models\LearningAttemptAnswer;
use App\Models\LearningProgress;
use App\Models\Level;
use App\Models\Question;
use App\Models\Store;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WooperlandContentService
{
    private const MODELS = [
        'topics' => Topic::class,
        'levels' => Level::class,
        'questions' => Question::class,
        'articles' => Article::class,
        'stores' => Store::class,
    ];

    public function list(User $user, string $resource): LengthAwarePaginator
    {
        $query = $this->model($resource)::query()->orderByDesc('id');

        if ($user->hasRole('content_editor')) {
            $query->whereIn('status', ['draft', 'published']);
        }

        return $query->paginate(50);
    }

    public function create(User $user, string $resource, array $data): Model
    {
        $model = $this->model($resource);
        $answers = $data['answers'] ?? null;
        unset($data['answers']);
        $data['status'] = 'draft';
        $data['created_by'] = $user->id;

        return DB::transaction(function () use ($model, $data, $answers, $resource) {
            $record = $model::create($data);
            if ($resource === 'questions') {
                $this->saveAnswers($record, $answers);
            }

            return $record->fresh();
        });
    }

    public function update(User $user, string $resource, int $id, array $data): Model
    {
        $record = $this->findEditable($user, $resource, $id);
        $answers = $data['answers'] ?? null;
        unset($data['answers']);

        return DB::transaction(function () use ($record, $resource, $data, $answers) {
            $record->update($data);
            if ($resource === 'questions') {
                $record->answers()->delete();
                $this->saveAnswers($record, $answers);
            }

            return $record->fresh();
        });
    }

    public function delete(User $user, string $resource, int $id): void
    {
        $record = $this->findEditable($user, $resource, $id);

        if ($resource === 'topics') {
            abort_if($record->levels()->exists(), 409, 'Remove the topic levels before deleting this topic.');
        }
        if ($resource === 'levels') {
            abort_if(
                LearningAttempt::where('level_id', $record->id)->exists()
                    || LearningProgress::where('level_id', $record->id)->exists(),
                409,
                'A level with learner history cannot be deleted.'
            );
        }
        if ($resource === 'questions') {
            abort_if(
                LearningAttemptAnswer::where('question_id', $record->id)->exists(),
                409,
                'A question with learner responses cannot be deleted.'
            );
        }
        if ($resource === 'articles') {
            abort_if($record->exchanges()->exists(), 409, 'An avatar with purchase history cannot be deleted.');
        }

        $record->delete();
    }

    public function publish(User $user, string $resource, int $id): Model
    {
        $record = $this->model($resource)::query()->findOrFail($id);

        if ($resource === 'questions') {
            abort_unless($record->answers()->count() === 4 && count($record->clues ?? []) === 5, 422);
            abort_unless(
                $record->answers()->where('answer', $record->correct_answer)->exists(),
                422,
                'The correct answer must match one of the four choices.'
            );
        }
        if ($resource === 'levels') {
            $questions = $record->questions()->with('answers')->get();
            abort_unless(
                $questions->count() === 10
                    && $questions->every(fn ($question) => $question->status === 'published'
                        && $question->answers->count() === 4
                        && count($question->clues ?? []) === 5
                        && $question->answers->contains('answer', $question->correct_answer)),
                422,
                'Publish all 10 questions before publishing this level.'
            );
        }
        if ($resource === 'articles') {
            $record->approved_by = $user->id;
        }

        $record->status = 'published';
        $record->save();

        return $record->fresh();
    }

    private function model(string $resource): string
    {
        abort_unless(isset(self::MODELS[$resource]), 404, 'Unknown content resource.');

        return self::MODELS[$resource];
    }

    private function findEditable(User $user, string $resource, int $id): Model
    {
        $query = $this->model($resource)::query();
        if ($user->hasRole('content_editor')) {
            $query->where('status', 'draft')->where('created_by', $user->id);
        }

        return $query->findOrFail($id);
    }

    private function saveAnswers(Question $question, array $answers): void
    {
        foreach (array_values($answers) as $index => $answer) {
            Answer::create([
                'question_id' => $question->id,
                'answer' => $answer,
                'option' => 'option'.($index + 1),
            ]);
        }
    }
}
