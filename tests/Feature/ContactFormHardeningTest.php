<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use App\Models\ConsultationApplication;
use App\Models\ContactFunnelEvent;
use App\Models\ContactSubmission;
use App\Models\User;
use App\Support\AssessmentToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContactFormHardeningTest extends TestCase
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
    }

    private function enquiry(array $overrides = []): array
    {
        static $n = 0;
        $n++;

        return array_replace([
            'form_flow' => 'contact-v2',
            'name' => 'Hardening Test', 'company_name' => 'Example Company',
            'email' => "hardening{$n}@example.test", 'phone' => '80123456' . str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'country_code' => '+234',
            'role' => 'Founder', 'industry' => 'Manufacturing',
            'company_website' => 'https://example.test',
            'selected_services' => ['Market Entry & Expansion'],
            'expansion_markets' => ['Nigeria'], 'message' => 'Find a distributor.',
            'referral_source' => 'LinkedIn', 'start_timeline' => 'Within the next month',
            'budget_range' => 12000, 'additional_notes' => null,
        ], $overrides);
    }

    // ---------- Budget routing ----------

    public function test_budget_routes_including_blank_budget_to_discovery(): void
    {
        $cases = [[1000, 'resources'], [0, 'resources'], [2000, 'consultation'], [5000, 'discovery'], ['', 'discovery'], [null, 'discovery']];

        foreach ($cases as [$budget, $route]) {
            $this->postJson('/contact', $this->enquiry(['budget_range' => $budget]))
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('outcome.route', $route);
        }

        $blank = ContactSubmission::where('project_details->budget_unspecified', true)->get();
        $this->assertCount(2, $blank);
        $blank->each(function (ContactSubmission $submission) {
            $this->assertNull($submission->budget_range);
            $this->assertSame('Not sure', $submission->budgetLabel());
        });
        $this->assertSame('£0', ContactSubmission::where('budget_range', 0)->sole()->budgetLabel());
    }

    public function test_budget_without_the_field_at_all_goes_to_discovery_and_stays_null(): void
    {
        $data = $this->enquiry();
        unset($data['budget_range']);

        $this->postJson('/contact', $data)->assertOk()->assertJsonPath('outcome.route', 'discovery');
        $this->assertNull(ContactSubmission::sole()->budget_range);
    }

    // ---------- Required / optional fields ----------

    public function test_website_role_and_markets_are_optional(): void
    {
        $data = $this->enquiry();
        unset($data['company_website'], $data['role'], $data['expansion_markets']);

        $this->postJson('/contact', $data)->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseCount('contact_submissions', 1);
    }

    public function test_blank_company_name_is_rejected(): void
    {
        $this->postJson('/contact', $this->enquiry(['company_name' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_name']);
        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_each_required_field_is_still_required(): void
    {
        foreach (['name', 'email', 'phone', 'company_name', 'industry', 'selected_services', 'message', 'referral_source', 'start_timeline'] as $field) {
            $data = $this->enquiry();
            unset($data[$field]);
            $this->postJson('/contact', $data)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        $this->assertDatabaseCount('contact_submissions', 0);
    }

    // ---------- Honest failures ----------

    public function test_database_failure_returns_503_and_emails_a_rescue_copy(): void
    {
        ContactSubmission::creating(function () {
            throw new \RuntimeException('Database is down');
        });

        $this->postJson('/contact', $this->enquiry(['email' => 'rescue@example.test']))
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('outcome');

        $this->assertDatabaseCount('contact_submissions', 0);
        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('contact@p23africa.com')
                && str_starts_with($mail->envelope()->subject, '⚠ NOT SAVED, please follow up: New contact form submission from')
                && str_contains($html, 'NOT SAVED TO THE DATABASE')
                && str_contains($html, 'rescue@example.test');
        });
    }

    public function test_team_email_uses_the_new_design_with_an_admin_button(): void
    {
        $this->postJson('/contact', $this->enquiry(['name' => 'Design Check', 'additional_notes' => 'Call after 5pm', 'budget_range' => 1000]))->assertOk();
        $submission = ContactSubmission::where('name', 'Design Check')->sole();

        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail) use ($submission) {
            if (!$mail->hasTo('contact@p23africa.com')) {
                return false;
            }
            $html = $mail->render();

            foreach ([
                'Hello P23 Africa team,',
                'Design Check from Example Company sent an enquiry through the website contact form.',
                'Open in admin dashboard',
                route('admin.contact.show', $submission->id),
                "What they're looking for:",
                'Find a distributor.',
                'Anything else they told us:',
                'Call after 5pm',
                'Resource Hub',
                '£1,000',
                'Enquiry ID',
                '#' . $submission->id,
                'mailto:' . $submission->email,
            ] as $text) {
                if (!str_contains($html, $text)) {
                    $this->fail('Team email is missing: ' . $text);
                }
            }

            $this->assertDoesNotMatchRegularExpression('/[–—]/u', strip_tags($html), 'team email should not use dashes');
            $this->assertStringNotContainsString('>P23 Africa<', $html, 'header shows only the logo');

            return !str_contains($html, 'NOT SAVED');
        });
    }

    public function test_rescue_email_has_a_reply_button_instead_of_an_admin_link(): void
    {
        ContactSubmission::creating(function () {
            throw new \RuntimeException('Database is down');
        });

        $this->postJson('/contact', $this->enquiry(['name' => 'Rescue Rita', 'email' => 'rita@example.test']))->assertStatus(503);

        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail) {
            $html = $mail->render();

            return str_contains($html, 'NOT SAVED TO THE DATABASE')
                && str_contains($html, 'Reply to Rescue Rita')
                && str_contains($html, 'mailto:rita@example.test')
                && !str_contains($html, 'Open in admin dashboard');
        });
    }

    public function test_team_email_shows_plain_next_step_and_full_phone(): void
    {
        $this->postJson('/contact', $this->enquiry(['budget_range' => '', 'country_code' => '+234', 'phone' => '8031234567']))
            ->assertOk();

        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail) {
            if (!$mail->hasTo('contact@p23africa.com')) {
                return false;
            }
            $html = $mail->render();

            return str_contains($html, '+234 8031234567')
                && !str_contains($html, 'Country Code:')
                && str_contains($html, 'Discovery call')
                && !preg_match('/<dd>\s*discovery\s*<\/dd>/', $html)
                && !str_contains($mail->envelope()->subject, 'NOT SAVED');
        });
    }

    public function test_fresh_token_endpoint_returns_a_csrf_token(): void
    {
        $response = $this->getJson('/contact/token')->assertOk();

        $this->assertNotEmpty($response->json('token'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    // ---------- Signed assessment tokens ----------

    public function test_unsigned_or_tampered_assessment_tokens_are_rejected(): void
    {
        $state = ['outcome' => 'discovery', 'name' => 'Forged', 'email' => 'forged@example.test', 'budget_range' => 5000];
        $unsigned = rtrim(strtr(base64_encode(json_encode($state)), '+/', '-_'), '=');
        [$payload, $signature] = explode('.', AssessmentToken::encode($state));
        $tampered = rtrim(strtr(base64_encode(json_encode(array_replace($state, ['email' => 'other@example.test']))), '+/', '-_'), '=') . '.' . $signature;

        foreach ([$unsigned, $tampered, $payload . '.bad'] as $token) {
            $this->get('/contact/discovery-call?assessment=' . urlencode($token))
                ->assertRedirect();
        }

        $this->assertDatabaseCount('contact_submissions', 0);
        $this->assertNull(AssessmentToken::decode($unsigned));
        $this->assertSame($state, AssessmentToken::decode(AssessmentToken::encode($state)));
    }

    public function test_replaying_a_server_token_reuses_the_saved_enquiry(): void
    {
        $url = $this->postJson('/contact', $this->enquiry(['budget_range' => 5000]))
            ->assertOk()->json('outcome.url');
        $this->assertStringContainsString('assessment=', $url);

        // A new visitor session (e.g. another container / cleared cookies) opening the same link twice.
        $this->flushSession();
        $this->get($url)->assertOk()->assertSee('Schedule Your Discovery Call');
        $this->flushSession();
        $this->get($url)->assertOk();

        $this->assertDatabaseCount('contact_submissions', 1);
    }

    public function test_consultation_flow_still_links_application_and_enquiry_both_ways(): void
    {
        $url = $this->postJson('/contact', $this->enquiry(['budget_range' => 2000]))->assertOk()->json('outcome.url');
        $this->get($url)->assertOk();
        $this->postJson('/contact/consultation/schedule', [
            'session_date' => now()->addDays(2)->format('Y-m-d'), 'session_time' => '11:00', 'timezone' => 'GMT',
        ])->assertOk();
        $this->post('/contact/consultation/challenges', ['key_challenges' => ['Scaling challenges']])->assertRedirect();

        $submission = ContactSubmission::sole();
        $application = ConsultationApplication::sole();
        $this->assertSame($application->id, $submission->consultationApplicationId());
        $this->assertEquals($submission->id, $application->enquiryDetails()['contact_submission_id']);
        $this->assertStringStartsWith('Consultation #' . $application->id, $submission->assessmentStage()['label']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/consultations/' . $application->id)
            ->assertOk()->assertSee('Original enquiry #' . $submission->id);
        $this->actingAs($admin)->get('/admin/contact/' . $submission->id)
            ->assertOk()->assertSee('Next Step')->assertSee('Open consultation #' . $application->id);
        $this->actingAs($admin)->get('/admin/consultations')
            ->assertOk()->assertSee('From enquiry #' . $submission->id);
    }

    // ---------- Funnel ----------

    public function test_funnel_records_steps_and_saved_event(): void
    {
        $flow = '7f1d2c3b-aaaa-bbbb-cccc-000000000001';
        foreach (['viewed', 'step_2', 'step_3', 'submit_clicked'] as $event) {
            $this->withHeader('User-Agent', self::BROWSER)
                ->post('/contact/funnel', ['flow_id' => $flow, 'event' => $event])->assertNoContent();
        }
        // Not allowed from the browser / not a known event / from a bot.
        $this->withHeader('User-Agent', self::BROWSER)->post('/contact/funnel', ['flow_id' => $flow, 'event' => 'saved'])->assertNoContent();
        $this->withHeader('User-Agent', self::BROWSER)->post('/contact/funnel', ['flow_id' => $flow, 'event' => 'hacked'])->assertNoContent();
        $this->withHeader('User-Agent', 'curl/8.0')->post('/contact/funnel', ['flow_id' => 'bot-flow-0001', 'event' => 'viewed'])->assertNoContent();

        $this->postJson('/contact', $this->enquiry(['flow_id' => $flow]))->assertOk();

        $summary = ContactFunnelEvent::summary(now()->subDay());
        $this->assertSame(['viewed' => 1, 'step_2' => 1, 'step_3' => 1, 'submit_clicked' => 1, 'saved' => 1, 'failed' => 0], $summary);
    }

    public function test_funnel_beacons_do_not_use_up_the_contact_form_rate_limit(): void
    {
        // A visitor reloading the page several times fires many funnel beacons.
        for ($i = 0; $i < 30; $i++) {
            $this->withHeader('User-Agent', self::BROWSER)
                ->post('/contact/funnel', ['flow_id' => 'flow-reload-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'event' => 'viewed'])
                ->assertNoContent();
        }
        $this->getJson('/contact/token')->assertOk();

        $this->postJson('/contact', $this->enquiry())->assertOk()->assertJsonPath('success', true);
    }

    public function test_contact_submit_is_still_rate_limited(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->postJson('/contact', ['form_flow' => 'contact-v2'])->assertUnprocessable();
        }

        $this->postJson('/contact', $this->enquiry())->assertStatus(429);
    }

    // ---------- Form markup ----------

    public function test_form_shows_required_markers_whatsapp_hint_and_optional_budget(): void
    {
        $html = $this->get('/contact')->assertOk()->getContent();

        $this->assertStringContainsString('placeholder="WhatsApp number (preferred)"', $html);
        $this->assertStringContainsString('data-placeholders="WhatsApp number (preferred)|WhatsApp no. (preferred)|WhatsApp (preferred)|Phone number"', $html);
        $this->assertStringNotContainsString('cf-required-note', $html);
        $this->assertStringNotContainsString('* Required', strip_tags($html));
        $this->assertSame(5, substr_count($html, 'cf-field cf-required'), 'name, phone, company, email, industry');
        $this->assertSame(4, substr_count($html, '<span class="cf-req" aria-hidden="true">*</span>'), 'the four required labels on slides 2 and 3');
        $this->assertStringContainsString('placeholder="Company/Brand Name"', $html);
        $this->assertMatchesRegularExpression('/id="cfCompany"[^>]*\srequired/', $html);
        $this->assertStringContainsString('data-funnel-url=', $html);
        $this->assertStringContainsString('data-token-url=', $html);
        $this->assertDoesNotMatchRegularExpression('/id="cfBudget"[^>]*\srequired/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="cfWebsite"[^>]*\srequired/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="cfRole"[^>]*\srequired/', $html);
        $this->assertMatchesRegularExpression('/name="referral_source"[^>]*\srequired/', $html);
    }

    // ---------- Admin inbox ----------

    public function test_readiness_slide_has_no_subtitle(): void
    {
        $script = file_get_contents(public_path('js/contact-flow.js'));

        $this->assertStringNotContainsString('commercial qualification', $script);
        $this->assertStringContainsString('description.hidden = !descriptions[index];', $script);
    }

    public function test_admin_contacts_show_route_stage_filter_and_funnel(): void
    {
        $this->postJson('/contact', $this->enquiry(['budget_range' => 500, 'name' => 'Resource Person']))->assertOk();
        $this->postJson('/contact', $this->enquiry(['budget_range' => null, 'name' => 'Unsure Person']))->assertOk();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/admin/contact')
            ->assertOk()
            ->assertSee('Route / Stage')
            ->assertSee('Contact form funnel')
            ->assertSee('Sent to Resource Hub')
            ->assertSee("Didn't schedule")
            ->assertSee('Not sure')
            ->assertDontSee('$500');

        $this->actingAs($admin)->get('/admin/contact?route=discovery')
            ->assertOk()->assertSee('Unsure Person')->assertDontSee('Resource Person');
    }

    public function test_legacy_consultation_form_redirects_to_contact(): void
    {
        $this->get('/book-consultation/form')->assertRedirect(locale_route('contact'));
    }

    public function test_legacy_budget_keeps_dollar_label(): void
    {
        $legacy = new ContactSubmission(['budget_range' => 500, 'project_details' => null]);
        $this->assertSame('$500', $legacy->budgetLabel());
        $this->assertNull((new ContactSubmission(['budget_range' => null]))->budgetLabel());
    }
}
