<?php

namespace Tests\Feature;

use App\Bridge\BridgeResources;
use App\Models\ContactDraft;
use App\Models\ContactSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContactDraftTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('supervisor', 'web');
        $this->withHeader('User-Agent', self::BROWSER);
    }

    private function answers(array $overrides = []): array
    {
        return array_replace([
            'form_flow' => 'contact-v2',
            'name' => 'Ada Draft', 'company_name' => 'Draft Co', 'email' => 'Ada@Example.test',
            'country_code' => '+234', 'phone' => '8031234567', 'industry' => 'Technology',
            'company_website' => '', 'role' => 'Founder',
            'selected_services' => ['Market Entry & Expansion'], 'message' => 'Find a distributor.',
            'expansion_markets' => ['Ghana'], 'referral_source' => 'LinkedIn',
            'start_timeline' => 'Within the next month', 'budget_range' => '3000', 'additional_notes' => 'Call after 5pm',
        ], $overrides);
    }

    private function saveDraft(string $key, int $reached, array $extra = [])
    {
        return $this->post('/contact/draft', array_merge($this->answers(), ['draft_key' => $key, 'reached_step' => $reached], $extra));
    }

    public function test_each_slide_is_saved_when_the_visitor_moves_on(): void
    {
        $key = (string) Str::uuid();

        $this->saveDraft($key, 2)->assertNoContent();
        $draft = ContactDraft::sole();
        $this->assertSame(2, $draft->reached_step);
        $this->assertSame('in_progress', $draft->status);
        $this->assertSame('Ada Draft', $draft->name);
        $this->assertSame('ada@example.test', $draft->email);
        $this->assertSame('+234 8031234567', $draft->fullPhone());
        $this->assertSame('Technology', $draft->answers['step_1']['industry']);
        $this->assertArrayNotHasKey('step_2', $draft->answers, 'slide 2 is only saved after Next on slide 2');
        $this->assertNotNull($draft->step_2_at);

        $this->saveDraft($key, 3, ['message' => 'Edited goals'])->assertNoContent();
        $draft->refresh();
        $this->assertSame(1, ContactDraft::count(), 'same draft is updated, not duplicated');
        $this->assertSame(3, $draft->reached_step);
        $this->assertSame('Edited goals', $draft->answers['step_2']['message']);
        $this->assertArrayNotHasKey('step_3', $draft->answers, 'slide 3 is only saved when Send is clicked');
        $this->assertSame('Stopped on slide 3', $draft->stageLabel());

        // Going back to slide 1 and pressing Next again never lowers how far they got.
        $this->saveDraft($key, 2, ['name' => 'Ada Changed'])->assertNoContent();
        $draft->refresh();
        $this->assertSame(3, $draft->reached_step);
        $this->assertSame('Ada Changed', $draft->name);
    }

    public function test_send_attempt_saves_all_three_slides_and_marks_failure(): void
    {
        $key = (string) Str::uuid();
        $this->saveDraft($key, 3, ['send_attempted' => 1, 'send_failed' => 1, 'unknown_field' => 'x'])->assertNoContent();

        $draft = ContactDraft::sole();
        $this->assertTrue($draft->send_failed);
        $this->assertNotNull($draft->send_attempted_at);
        $this->assertSame('3000', (string) $draft->answers['step_3']['budget_range']);
        $this->assertSame('Clicked send, but it failed', $draft->stageLabel());
        $this->assertStringNotContainsString('unknown_field', json_encode($draft->answers));
        $slides = $draft->answersBySlide();
        $this->assertSame('£3,000', $slides[3]['fields']['Budget (GBP)']);
    }

    public function test_bots_and_bad_keys_are_not_saved(): void
    {
        $this->withHeader('User-Agent', 'curl/8.0')->post('/contact/draft', array_merge($this->answers(), ['draft_key' => (string) Str::uuid(), 'reached_step' => 2]))->assertNoContent();
        $this->withHeader('User-Agent', self::BROWSER)->post('/contact/draft', array_merge($this->answers(), ['draft_key' => 'not-a-uuid', 'reached_step' => 2]))->assertNoContent();
        $this->post('/contact/draft', array_merge($this->answers(), ['draft_key' => (string) Str::uuid(), 'reached_step' => 1]))->assertNoContent();

        $this->assertSame(0, ContactDraft::count());
    }

    public function test_sending_the_form_marks_the_draft_submitted_and_a_late_save_cannot_reopen_it(): void
    {
        $key = (string) Str::uuid();
        $this->saveDraft($key, 3)->assertNoContent();

        $this->postJson('/contact', $this->answers(['draft_key' => $key, 'budget_range' => 1000]))->assertOk()->assertJsonPath('success', true);

        $draft = ContactDraft::sole();
        $submission = ContactSubmission::sole();
        $this->assertTrue($draft->isSubmitted());
        $this->assertSame($submission->id, $draft->contact_submission_id);

        // The "send clicked" save can arrive after the enquiry is already saved.
        $this->saveDraft($key, 3, ['send_attempted' => 1, 'send_failed' => 1])->assertNoContent();
        $draft->refresh();
        $this->assertTrue($draft->isSubmitted());
        $this->assertFalse($draft->send_failed);
    }

    public function test_a_late_save_under_a_new_key_is_closed_by_email(): void
    {
        $this->postJson('/contact', $this->answers(['budget_range' => 1000]))->assertOk();

        $this->saveDraft((string) Str::uuid(), 3, ['send_attempted' => 1])->assertNoContent();
        $this->assertTrue(ContactDraft::sole()->isSubmitted());
    }

    public function test_drafts_with_the_same_email_close_when_that_person_sends_from_another_device(): void
    {
        $this->saveDraft((string) Str::uuid(), 2)->assertNoContent();
        $this->postJson('/contact', $this->answers(['email' => 'ada@example.test', 'budget_range' => 1000]))->assertOk();

        $this->assertTrue(ContactDraft::sole()->isSubmitted());
        $this->assertSame(1, ContactSubmission::count(), 'drafts never create enquiries');
    }

    public function test_drafts_are_mirrored_to_the_marketing_engine(): void
    {
        $this->assertSame('contact_drafts', BridgeResources::forModel(ContactDraft::class));
        $this->assertContains(ContactDraft::class, BridgeResources::pushedModels());
    }

    public function test_draft_saves_have_their_own_rate_limit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->saveDraft((string) Str::uuid(), 2)->assertNoContent();
        }
        $this->saveDraft((string) Str::uuid(), 2)->assertStatus(429);

        // The real Send still works.
        $this->postJson('/contact', $this->answers(['email' => 'other@example.test', 'budget_range' => 1000]))->assertOk();
    }

    public function test_old_incomplete_drafts_are_pruned_but_submitted_ones_are_kept(): void
    {
        $old = ContactDraft::create(['draft_key' => (string) Str::uuid(), 'reached_step' => 2, 'answers' => ['step_1' => ['name' => 'Old']]]);
        $kept = ContactDraft::create(['draft_key' => (string) Str::uuid(), 'reached_step' => 2, 'status' => 'submitted']);
        $recent = ContactDraft::create(['draft_key' => (string) Str::uuid(), 'reached_step' => 2]);
        ContactDraft::whereKey([$old->id, $kept->id])->update(['updated_at' => now()->subDays(91)]);

        $this->artisan('model:prune', ['--model' => [ContactDraft::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($kept);
        $this->assertModelExists($recent);
    }

    public function test_contact_form_has_the_draft_url_without_a_saving_notice(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('data-draft-url=', false)
            ->assertDontSee('We save your answers as you go', false)
            ->assertSee('id="cfRestored"', false)
            ->assertSee('id="cfStartOver"', false);
    }

    // ---------- Admin ----------

    private function admin(string $role = 'admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_admin_pages_list_filter_show_and_follow_up(): void
    {
        $key = (string) Str::uuid();
        $this->saveDraft($key, 3)->assertNoContent();
        $this->saveDraft((string) Str::uuid(), 2, ['name' => 'Bola Two', 'email' => 'bola@example.test'])->assertNoContent();
        $draft = ContactDraft::where('draft_key', $key)->sole();

        $this->get('/admin/contact/incomplete')->assertRedirect();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/contact/incomplete')
            ->assertOk()->assertSee('Ada Draft')->assertSee('Bola Two')->assertSee('+234 8031234567');
        $this->actingAs($admin)->get('/admin/contact/incomplete?reached=3')
            ->assertOk()->assertSee('Ada Draft')->assertDontSee('Bola Two');
        $this->actingAs($admin)->get('/admin/contact/incomplete?search=bola')
            ->assertOk()->assertSee('Bola Two')->assertDontSee('Ada Draft');

        $this->actingAs($admin)->get('/admin/contact/incomplete/' . $draft->id)
            ->assertOk()
            ->assertSee('Slide 1: About you')
            ->assertSee('Find a distributor.')
            ->assertSee('Reached, not saved')
            ->assertSee('Mark as followed up');

        $this->actingAs($admin)->post('/admin/contact/incomplete/' . $draft->id . '/follow-up', ['done' => 1])->assertRedirect();
        $this->assertNotNull($draft->fresh()->followed_up_at);
        $this->assertSame($admin->id, $draft->fresh()->followed_up_by);
        $this->actingAs($admin)->get('/admin/contact/incomplete')->assertDontSee('Ada Draft');
        $this->actingAs($admin)->get('/admin/contact/incomplete?status=followed_up')->assertSee('Ada Draft');

        $this->actingAs($admin)->get('/admin/contact')
            ->assertOk()->assertSee('incomplete-enquiries-link', false)->assertSee('View incomplete enquiries');
    }

    public function test_only_admins_can_delete_and_supervisors_can_view(): void
    {
        $this->saveDraft((string) Str::uuid(), 2)->assertNoContent();
        $draft = ContactDraft::sole();

        $this->actingAs($this->admin('supervisor'))->get('/admin/contact/incomplete/' . $draft->id)->assertOk();
        $this->actingAs($this->admin('supervisor'))->delete('/admin/contact/incomplete/' . $draft->id)->assertForbidden();
        $this->actingAs($this->admin())->delete('/admin/contact/incomplete/' . $draft->id)->assertRedirect();
        $this->assertModelMissing($draft);
    }

    public function test_contact_export_route_is_no_longer_swallowed_by_the_show_route(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/contact/export');
        $this->assertNotSame(404, $response->getStatusCode());
        $this->assertTrue($response->isOk() || $response->isRedirection());
    }
}
