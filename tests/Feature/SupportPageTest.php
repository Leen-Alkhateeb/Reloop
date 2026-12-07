<?php

namespace Tests\Feature;

use App\Mail\SupportRequestMail;
use App\Models\CommunityPost;
use App\Models\CommunityReport;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupportPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_page_is_public_localized_and_linked_once_from_the_footer(): void
    {
        app()->setLocale('ar');

        $response = $this->get(route('support'));

        $response->assertOk()
            ->assertSee(__('ui.support_title'))
            ->assertSee(__('ui.support_email'))
            ->assertSee(route('support.send'), false)
            ->assertSee('support-form', false);

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'href="'.route('support').'"'),
            'The support page should be linked from the footer only.'
        );
    }

    public function test_support_page_renders_english_content(): void
    {
        app()->setLocale('en');

        $this->get(route('support'))
            ->assertOk()
            ->assertSee('How can we help?')
            ->assertSee('Tell us about the issue');
    }

    public function test_support_form_sends_the_issue_to_the_configured_support_email(): void
    {
        Mail::fake();

        $this->post(route('support.send'), [
            'name' => 'Taylor Example',
            'email' => 'taylor@example.com',
            'subject' => 'Cannot place an order',
            'message' => 'The checkout button is not working.',
        ])->assertRedirect(route('support'))
            ->assertSessionHas('status', __('ui.support_sent'));

        Mail::assertSent(SupportRequestMail::class, function (SupportRequestMail $mail): bool {
            return $mail->hasTo(config('app.support_email'))
                && $mail->senderName === 'Taylor Example'
                && $mail->senderEmail === 'taylor@example.com'
                && $mail->issueSubject === 'Cannot place an order'
                && $mail->issueMessage === 'The checkout button is not working.';
        });
    }

    public function test_support_form_rejects_invalid_email_without_sending_mail(): void
    {
        Mail::fake();

        $this->from(route('support'))->post(route('support.send'), [
            'name' => 'Taylor Example',
            'email' => 'not-an-email',
            'subject' => 'Help',
            'message' => 'I need help.',
        ])->assertRedirect(route('support'))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_support_requests_appear_in_admin_reports_and_can_be_resolved(): void
    {
        Mail::fake();
        $this->post(route('support.send'), [
            'name' => 'Taylor Example',
            'email' => 'taylor@example.com',
            'subject' => 'Cannot place an order',
            'message' => 'The checkout button is not working.',
        ])->assertRedirect(route('support'));

        $supportRequest = SupportRequest::query()->sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $communityReport = CommunityReport::create([
            'reporter_id' => $admin->id,
            'reportable_type' => CommunityPost::class,
            'reportable_id' => 999,
            'reason' => 'A community post needs review.',
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.admin.reports.index'))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment([
                'id' => 'support-'.$supportRequest->id,
                'reporter' => 'Taylor Example',
                'reporter_email' => 'taylor@example.com',
                'reportable_type' => __('admin.support_request'),
                'reason' => 'Cannot place an order: The checkout button is not working.',
                'status' => 'open',
            ])
            ->assertJsonFragment([
                'id' => $communityReport->id,
                'reportable_type' => 'CommunityPost',
                'reportable_id' => 999,
                'reason' => 'A community post needs review.',
            ]);

        $this->patchJson(route('api.admin.reports.update', 'support-'.$supportRequest->id), [
            'status' => 'resolved',
        ])->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('support_requests', [
            'id' => $supportRequest->id,
            'status' => 'resolved',
        ]);
    }
}
