<?php

namespace Tests\Feature;

use App\Bridge\BridgeOutbox;
use App\Bridge\BridgeResources;
use App\Mail\ChallengeResult;
use App\Mail\ChallengeSubmission;
use App\Models\QuizDraft;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Support\QuizAssessment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuizAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['quiz_assessment.notify_email' => 'team@example.test']);
        $this->withHeader('User-Agent', self::BROWSER);
    }

    private function answers(int $value, bool $na = false): array
    {
        $answers = [];
        foreach (QuizAssessment::questionIds() as $id) {
            if ($na && in_array($id, QuizAssessment::optionalQuestionIds(), true)) {
                continue;
            }
            $answers[$id] = $value;
        }

        return $answers;
    }

    private function payload(array $answers, bool $na = false, array $extra = []): array
    {
        return array_replace([
            'draft_key' => (string) Str::uuid(),
            'full_name' => 'Ada Quiz',
            'email' => 'Ada@Example.test',
            'phone' => '',
            'company_name' => 'Quiz Co',
            'website' => 'www.quizco.test',
            'role' => '',
            'industry' => 'FinTech',
            'target_markets' => ['Kenya', 'Ghana'],
            'expansion_plans' => '',
            'cat5_na' => $na,
            'answers' => $answers,
            'company_fax' => '',
        ], $extra);
    }

    public function test_a_finished_assessment_is_scored_saved_and_emailed(): void
    {
        $response = $this->postJson('/submit-challenge', $this->payload($this->answers(3)));

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('result.total_score', 42)
            ->assertJsonPath('result.max_score', 42)
            ->assertJsonPath('result.percentage', 100)
            ->assertJsonPath('result.tier.id', 'tier4')
            ->assertJsonPath('result.priority_gap', false);

        $submission = QuizSubmission::sole();
        $this->assertSame('ada@example.test', $submission->email);
        $this->assertSame('https://www.quizco.test', $submission->website);
        $this->assertNull($submission->phone);
        $this->assertNull($submission->role);
        $this->assertNull($submission->biggest_risk_category);
        $this->assertSame(['Kenya', 'Ghana'], $submission->target_markets);
        $this->assertSame($response->json('submission_id'), $submission->id);

        Mail::assertSent(ChallengeSubmission::class, fn ($mail) => $mail->hasTo('team@example.test') && $mail->build()->hasReplyTo('ada@example.test'));
        Mail::assertSent(ChallengeResult::class, fn ($mail) => $mail->hasTo('ada@example.test'));
    }

    public function test_every_possible_score_lands_in_the_right_tier(): void
    {
        foreach ([false, true] as $na) {
            $max = QuizAssessment::maxScore($na);
            $this->assertSame($na ? 36 : 42, $max);
            for ($total = 0; $total <= $max; $total++) {
                $answers = $this->answers(0, $na);
                $left = $total;
                foreach ($answers as $id => $_) {
                    $answers[$id] = min(3, $left);
                    $left -= $answers[$id];
                }
                $result = QuizAssessment::score($answers, $na, 'en');
                $pct = (int) round($total / $max * 100);
                $expected = $pct <= 33 ? 'tier1' : ($pct <= 60 ? 'tier2' : ($pct <= 81 ? 'tier3' : 'tier4'));
                $this->assertSame($total, $result['total_score']);
                $this->assertSame($pct, $result['percentage']);
                $this->assertSame($expected, $result['tier']['id'], "total {$total}/{$max}");
            }
        }
    }

    public function test_category_bands_and_biggest_risk(): void
    {
        $answers = $this->answers(3);
        $answers['q3_1'] = 0;
        $answers['q3_2'] = 1;

        $result = QuizAssessment::score($answers, false, 'en');

        $this->assertTrue($result['priority_gap']);
        $this->assertSame(3, $result['lowest_category']['id']);
        $this->assertSame('red', $result['categories'][2]['band']);
        $this->assertSame('green', $result['categories'][0]['band']);

        $this->postJson('/submit-challenge', $this->payload($answers))->assertOk();
        $this->assertSame('Competitive position (1/6)', QuizSubmission::sole()->biggest_risk_category);
    }

    public function test_category_five_can_be_marked_not_applicable(): void
    {
        $answers = $this->answers(2, true);

        $this->postJson('/submit-challenge', $this->payload($answers, false))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['answers.q5_1', 'answers.q5_2']);

        $response = $this->postJson('/submit-challenge', $this->payload($answers + ['q5_1' => 3, 'q5_2' => 3], true))->assertOk();
        $response->assertJsonPath('result.max_score', 36)->assertJsonPath('result.categories.4.band', 'na');
        $this->assertArrayNotHasKey('q5_1', QuizSubmission::sole()->answers);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->postJson('/submit-challenge', $this->payload($this->answers(1), false, ['website' => 'javascript:alert(1)']))
            ->assertStatus(422)->assertJsonValidationErrors('website');
        $this->postJson('/submit-challenge', $this->payload($this->answers(4)))
            ->assertStatus(422)->assertJsonValidationErrors('answers.q1_1');
        $this->postJson('/submit-challenge', $this->payload($this->answers(1), false, ['email' => 'not-an-email']))
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/submit-challenge', $this->payload($this->answers(1), false, ['target_markets' => ['Atlantis']]))
            ->assertStatus(422)->assertJsonValidationErrors('target_markets.0');
        $this->postJson('/submit-challenge', $this->payload($this->answers(1) + ['evil' => 'x']))->assertOk();

        $this->assertArrayNotHasKey('evil', QuizSubmission::sole()->answers);
    }

    public function test_bots_get_an_answer_but_nothing_is_saved_or_sent(): void
    {
        $this->postJson('/submit-challenge', $this->payload($this->answers(2), false, ['company_fax' => 'spam']))
            ->assertOk()->assertJsonPath('submission_id', null);

        $this->assertSame(0, QuizSubmission::count());
        Mail::assertNothingSent();
    }

    public function test_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/submit-challenge', $this->payload($this->answers(1)))->assertOk();
        }
        $this->postJson('/submit-challenge', $this->payload($this->answers(1)))->assertStatus(429);
        $this->assertSame(10, QuizSubmission::count());
    }

    public function test_result_emails_to_one_address_are_capped_per_hour(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/submit-challenge', $this->payload($this->answers(1)))->assertOk();
        }

        Mail::assertSent(ChallengeSubmission::class, 5);
        Mail::assertSent(ChallengeResult::class, 3);
    }

    public function test_each_step_is_saved_and_closed_when_finished(): void
    {
        $key = (string) Str::uuid();
        $base = $this->payload([], false, ['draft_key' => $key]);

        $this->postJson('/quiz/draft', $base + ['reached_step' => 2])->assertNoContent();
        $draft = QuizDraft::sole();
        $this->assertSame('in_progress', $draft->status);
        $this->assertSame(2, $draft->reached_step);
        $this->assertSame('ada@example.test', $draft->email);
        $this->assertSame('Quiz Co', $draft->company_name);
        $this->assertSame(0, $draft->answeredCount());

        $this->postJson('/quiz/draft', array_replace($base, ['reached_step' => 4, 'answers' => ['q1_1' => 2, 'q1_2' => 1, 'q2_1' => 0, 'q2_2' => 3]]))->assertNoContent();
        $draft->refresh();
        $this->assertSame(4, $draft->reached_step);
        $this->assertSame(4, $draft->answeredCount());
        $this->assertStringContainsString('step 4 of 8', $draft->stageLabel());

        // An older save arriving late never moves the visitor backwards.
        $this->postJson('/quiz/draft', $base + ['reached_step' => 3])->assertNoContent();
        $this->assertSame(4, $draft->refresh()->reached_step);

        $this->postJson('/submit-challenge', $this->payload($this->answers(2), false, ['draft_key' => $key]))->assertOk();
        $draft->refresh();
        $this->assertTrue($draft->isSubmitted());
        $this->assertSame(QuizSubmission::sole()->id, $draft->quiz_submission_id);

        // Saves after finishing do not reopen it.
        $this->postJson('/quiz/draft', $base + ['reached_step' => 8, 'submit_attempted' => true])->assertNoContent();
        $this->assertTrue($draft->refresh()->isSubmitted());
    }

    public function test_a_retake_is_not_closed_by_the_previous_assessment(): void
    {
        $first = (string) Str::uuid();
        $this->postJson('/quiz/draft', $this->payload([], false, ['draft_key' => $first, 'reached_step' => 2]))->assertNoContent();
        $this->postJson('/submit-challenge', $this->payload($this->answers(1), false, ['draft_key' => $first]))->assertOk();

        $this->travel(5)->seconds();
        $retake = (string) Str::uuid();
        $this->postJson('/quiz/draft', $this->payload($this->answers(2), false, ['draft_key' => $retake, 'reached_step' => 8, 'submit_attempted' => true]))->assertNoContent();

        // Pressing View Results saves the step first: it must stay open until its own submit lands.
        $draft = QuizDraft::where('draft_key', $retake)->sole();
        $this->assertFalse($draft->isSubmitted());

        $this->postJson('/submit-challenge', $this->payload($this->answers(2), false, ['draft_key' => $retake]))->assertOk();
        $second = QuizSubmission::where('draft_key', $retake)->sole();
        $this->assertSame($second->id, $draft->refresh()->quiz_submission_id);
        $this->assertNotSame($second->id, QuizDraft::where('draft_key', $first)->sole()->quiz_submission_id);
    }

    public function test_a_failed_finish_is_recorded_on_the_draft(): void
    {
        $key = (string) Str::uuid();
        $this->postJson('/quiz/draft', $this->payload($this->answers(1), false, ['draft_key' => $key, 'reached_step' => 8, 'submit_attempted' => true, 'submit_failed' => true]))->assertNoContent();

        $draft = QuizDraft::sole();
        $this->assertNotNull($draft->submit_attempted_at);
        $this->assertTrue($draft->submit_failed);
        $this->assertSame('Clicked View Results, but it failed', $draft->stageLabel());
    }

    public function test_bad_or_bot_draft_saves_are_ignored(): void
    {
        $this->postJson('/quiz/draft', ['draft_key' => 'nope', 'reached_step' => 2])->assertNoContent();
        $this->postJson('/quiz/draft', $this->payload([], false, ['reached_step' => 2, 'company_fax' => 'bot']))->assertNoContent();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->postJson('/quiz/draft', $this->payload([], false, ['reached_step' => 2]))->assertNoContent();

        $this->assertSame(0, QuizDraft::count());
    }

    public function test_finished_assessments_and_drafts_are_mirrored_to_the_marketing_engine(): void
    {
        $this->assertSame('quiz_submissions', BridgeResources::forModel(QuizSubmission::class));
        $this->assertSame('quiz_drafts', BridgeResources::forModel(QuizDraft::class));
        config(['bridge.enabled' => true]);

        $this->postJson('/quiz/draft', $this->payload([], false, ['reached_step' => 2]))->assertNoContent();
        $this->assertSame(1, BridgeOutbox::where('resource', 'quiz_drafts')->count());

        $this->postJson('/submit-challenge', $this->payload($this->answers(2)))->assertOk();
        $this->assertSame(1, BridgeOutbox::where('resource', 'quiz_submissions')->count());
        $this->assertSame(1, BridgeOutbox::where('resource', 'quiz_drafts')->count(), 'closing the draft updates the same pending change');
    }

    public function test_the_visitor_gets_the_quiz_and_result_email_in_their_language(): void
    {
        $this->get('/fr/quiz/start')->assertOk()
            ->assertSee('COMMENÇONS PAR VOTRE ENTREPRISE')
            ->assertSee('fr\\/submit-challenge', false)
            ->assertDontSee("LET'S START WITH YOUR BUSINESS");

        $response = $this->postJson('/fr/submit-challenge', $this->payload($this->answers(2)))->assertOk();
        $response->assertJsonPath('result.tier.name', 'Presque prêt pour le marché');

        $submission = QuizSubmission::sole();
        $this->assertSame('fr', $submission->locale);
        $this->assertSame('Almost Market-Ready', $submission->tier_name);

        Mail::assertSent(ChallengeResult::class, function (ChallengeResult $mail) {
            $this->assertSame('fr', $mail->locale);
            $html = $mail->render();
            $this->assertStringContainsString('Votre bilan de préparation', $html);

            return true;
        });
    }

    public function test_every_language_has_every_quiz_text(): void
    {
        $flatten = function (array $words, string $prefix = '') use (&$flatten): array {
            $keys = [];
            foreach ($words as $key => $value) {
                $keys = array_merge($keys, is_array($value) ? $flatten($value, $prefix.$key.'.') : [$prefix.$key]);
            }

            return $keys;
        };
        $english = $flatten(Lang::get('quiz_assessment', [], 'en'));
        $englishQuiz = array_keys(Lang::get('quiz', [], 'en'));

        foreach (['fr', 'de', 'nl'] as $locale) {
            $this->assertEqualsCanonicalizing($english, $flatten(Lang::get('quiz_assessment', [], $locale)), "quiz_assessment.php ({$locale})");
            $this->assertEqualsCanonicalizing($englishQuiz, array_keys(Lang::get('quiz', [], $locale)), "quiz.php ({$locale})");
        }
        foreach (QuizAssessment::markets() as $market) {
            $this->assertContains('markets.'.$market, $english);
        }
    }

    public function test_quiz_pages_and_old_result_links(): void
    {
        $this->get('/quiz/start')->assertOk()->assertSee('assessmentCard', false)->assertSee('company_fax', false);
        $this->get('/quiz')->assertOk();
        $this->get('/quiz/result/fragile-funnel')->assertRedirect('/quiz')->assertStatus(301);
    }

    public function test_admins_can_see_finished_and_incomplete_assessments(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->postJson('/submit-challenge', $this->payload($this->answers(2)))->assertOk();
        $this->postJson('/quiz/draft', $this->payload(['q1_1' => 1], false, ['email' => 'half@example.test', 'full_name' => 'Half Done', 'reached_step' => 3]))->assertNoContent();
        $submission = QuizSubmission::sole();
        $draft = QuizDraft::where('email', 'half@example.test')->sole();

        $this->actingAs($admin)->get('/admin/quiz-assessments')->assertOk()->assertSee('Ada Quiz');
        $this->actingAs($admin)->get('/admin/quiz-assessments/'.$submission->id)->assertOk()->assertSee('Competitive position');
        $this->actingAs($admin)->get('/admin/quiz-assessments/incomplete')->assertOk()->assertSee('Half Done')->assertDontSee('Ada Quiz');
        $this->actingAs($admin)->get('/admin/quiz-assessments/incomplete/'.$draft->id)->assertOk()->assertSee('1: Early stage');
        $this->actingAs($admin)->post('/admin/quiz-assessments/incomplete/'.$draft->id.'/follow-up', ['done' => 1])->assertRedirect();
        $this->assertNotNull($draft->refresh()->followed_up_at);
    }

    public function test_guests_cannot_see_the_admin_pages(): void
    {
        $this->get('/admin/quiz-assessments')->assertRedirect();
        $this->get('/admin/quiz-assessments/incomplete')->assertRedirect();
    }
}
