<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Children;
use App\Models\Level;
use App\Models\LearningAttempt;
use App\Models\Question;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\WooperlandStarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WooperlandTest extends TestCase
{
    use RefreshDatabase;

    public function test_answer_is_revealed_only_after_submission_and_rewards_are_first_completion_only(): void
    {
        $this->seed(WooperlandStarterSeeder::class);
        $parent = $this->createParent();
        $child = $this->createChild($parent);
        $this->actingAs($parent)->withSession(['parent_unlocked' => true]);
        $level = Level::query()->where('sequence', 1)->firstOrFail();

        $attempt = $this->postJson("/api/children/{$child->id}/levels/{$level->id}/attempts", [])
            ->assertCreated()
            ->assertJsonMissingPath('questions.0.correct_answer')
            ->json('attempt_id');

        foreach ($level->questions()->with('answers')->get() as $question) {
            $correct = $question->answers->firstWhere('answer', $question->correct_answer);
            $this->postJson("/api/children/{$child->id}/attempts/{$attempt}/answers", [
                'question_id' => $question->id,
                'answer_id' => $correct->id,
            ])->assertOk()->assertJsonPath('correct_answer', $question->correct_answer);
        }

        $this->postJson("/api/children/{$child->id}/attempts/{$attempt}/complete", [])
            ->assertOk()
            ->assertJsonPath('score', 150)
            ->assertJsonPath('diamonds_awarded', 15);

        $retry = $this->postJson("/api/children/{$child->id}/levels/{$level->id}/attempts", [])
            ->assertCreated()
            ->json('attempt_id');
        foreach ($level->questions()->with('answers')->get() as $question) {
            $correct = $question->answers->firstWhere('answer', $question->correct_answer);
            $this->postJson("/api/children/{$child->id}/attempts/{$retry}/answers", [
                'question_id' => $question->id,
                'answer_id' => $correct->id,
            ])->assertOk();
        }
        $this->postJson("/api/children/{$child->id}/attempts/{$retry}/complete", [])
            ->assertOk()
            ->assertJsonPath('diamonds_awarded', 0);

        $this->assertSame(15, $child->fresh()->diamonds);
    }

    public function test_parent_cannot_read_or_modify_another_family_child(): void
    {
        $firstParent = $this->createParent('first@example.test');
        $secondParent = $this->createParent('second@example.test');
        $firstChild = $this->createChild($firstParent, 'Sol');
        $secondChild = $this->createChild($secondParent, 'Luna');
        $this->actingAs($firstParent)->withSession(['parent_unlocked' => true]);

        $this->getJson('/api/children')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nickname', 'Sol');
        $this->getJson("/api/children/{$secondChild->id}")->assertNotFound();
        $this->putJson("/api/children/{$secondChild->id}", ['nickname' => 'Changed'])->assertNotFound();
        $this->deleteJson("/api/children/{$secondChild->id}")->assertNotFound();
        $this->assertSame('Luna', $secondChild->fresh()->nickname);
    }

    public function test_parent_can_delete_an_owned_child_profile(): void
    {
        $parent = $this->createParent();
        $child = $this->createChild($parent);

        $this->actingAs($parent)->withSession(['parent_unlocked' => true])
            ->deleteJson("/api/children/{$child->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Child profile deleted.');

        $this->assertDatabaseMissing('childrens', ['id' => $child->id]);
    }

    public function test_store_purchases_are_idempotent_and_refunds_do_not_duplicate_diamonds(): void
    {
        $parent = $this->createParent();
        $child = $this->createChild($parent);
        $child->forceFill(['diamonds' => 25])->save();
        $store = Store::create(['name' => 'Wooper shop', 'description' => 'Avatars', 'status' => 'published']);
        $article = Article::create([
            'name' => 'Explorer',
            'description' => 'A profile avatar',
            'price' => 10,
            'type' => 'normal',
            'status' => 'published',
            'store_id' => $store->id,
        ]);
        $this->actingAs($parent)->withSession(['parent_unlocked' => true]);
        $purchasePath = "/api/children/{$child->id}/store/{$article->id}/purchase";

        $this->postJson($purchasePath, [])->assertCreated()->assertJsonPath('diamonds', 15);
        $this->postJson($purchasePath, [])->assertOk()->assertJsonPath('diamonds', 15);
        $this->postJson("/api/children/{$child->id}/store/{$article->id}/equip", [])
            ->assertOk();
        $this->assertSame($article->id, $child->fresh()->avatar_article_id);
        $refundPath = "/api/children/{$child->id}/store/{$article->id}/refund";

        $this->postJson($refundPath, [])->assertOk()->assertJsonPath('diamonds', 25);
        $this->postJson($refundPath, [])->assertOk()->assertJsonPath('diamonds', 25);
        $this->assertNull($child->fresh()->avatar_article_id);
    }

    public function test_draft_questions_are_not_playable_or_publishable_with_their_level(): void
    {
        $this->seed(WooperlandStarterSeeder::class);
        $parent = $this->createParent();
        $child = $this->createChild($parent);
        $level = Level::query()->where('sequence', 1)->firstOrFail();
        $question = $level->questions()->firstOrFail();
        $question->update(['status' => 'draft']);
        $level->update(['status' => 'draft']);

        $admin = $this->createParent('admin@example.test');
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)
            ->postJson("/api/admin/content/levels/{$level->id}/publish", [])
            ->assertUnprocessable();

        $level->forceFill(['status' => 'published'])->save();
        $this->actingAs($parent)->withSession(['parent_unlocked' => true])
            ->postJson("/api/children/{$child->id}/levels/{$level->id}/attempts", [])
            ->assertUnprocessable()
            ->assertJsonMissingPath('questions.0');
    }

    public function test_parent_summary_includes_time_in_active_abandoned_attempts(): void
    {
        $this->seed(WooperlandStarterSeeder::class);
        $parent = $this->createParent();
        $child = $this->createChild($parent);
        $level = Level::query()->where('sequence', 1)->firstOrFail();

        LearningAttempt::create([
            'children_id' => $child->id,
            'level_id' => $level->id,
            'status' => 'paused',
            'elapsed_seconds' => 90,
        ]);
        LearningAttempt::create([
            'children_id' => $child->id,
            'level_id' => $level->id,
            'status' => 'in_progress',
            'elapsed_seconds' => 20,
            'active_since' => now()->subSeconds(90),
        ]);

        $response = $this->actingAs($parent)->withSession(['parent_unlocked' => true])
            ->getJson("/api/children/{$child->id}/summary")
            ->assertOk()
            ->assertJsonPath('attempts', 2);

        $this->assertGreaterThanOrEqual(200, $response->json('play_seconds'));
    }

    private function createParent(string $email = 'parent@example.test'): User
    {
        return User::create([
            'name' => 'Parent',
            'last_name' => 'Account',
            'email' => $email,
            'password' => Hash::make('Correct-Horse-42'),
            'role' => 'parent',
            'status' => 'active',
            'terms_accepted_at' => now(),
        ]);
    }

    private function createChild(User $parent, string $nickname = 'Sol'): Children
    {
        return $parent->children()->create([
            'nickname' => $nickname,
            'relation' => 'child',
        ]);
    }
}
