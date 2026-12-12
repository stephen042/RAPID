<?php

namespace Tests\Feature;

use App\Jobs\DispatchCampaignEmails;
use App\Jobs\SendCampaignEmail;
use App\Livewire\Dash\EmailCampaigns;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class EmailCampaignsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_managers_can_access_campaign_management(): void
    {
        $manager = $this->customer('manager@example.com', 'MANAGER');
        $client = $this->customer('client@example.com', 'CLIENT');

        $this->actingAs($client)
            ->get(route('email-campaigns'))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('email-campaigns'))
            ->assertOk();
    }

    public function test_admin_can_queue_a_campaign_for_selected_customers(): void
    {
        Queue::fake();

        $manager = $this->customer('manager@example.com', 'MANAGER');
        $german = $this->customer('german@example.com', 'CLIENT', 'de');
        $english = $this->customer('english@example.com', 'CLIENT', 'en');

        Livewire::actingAs($manager)
            ->test(EmailCampaigns::class)
            ->set('recipient_scope', 'selected')
            ->set('selected_recipients', [$german->id, $english->id])
            ->set('language_mode', 'recipient')
            ->set('subject_de', 'Deutscher Betreff')
            ->set('subject_en', 'English subject')
            ->set('heading_de', 'Deutsche Überschrift')
            ->set('heading_en', 'English heading')
            ->set('body_de', 'Deutscher Inhalt.')
            ->set('body_en', 'English content.')
            ->call('prepareSend')
            ->assertSet('confirmingSend', true)
            ->assertSet('confirmRecipientCount', 2)
            ->call('confirmSend')
            ->assertSet('confirmingSend', false)
            ->assertHasNoErrors();

        $campaign = EmailCampaign::firstOrFail();

        $this->assertSame(EmailCampaign::STATUS_QUEUED, $campaign->status);
        $this->assertSame(2, $campaign->recipient_count);
        $this->assertDatabaseCount('email_campaign_recipients', 2);
        $this->assertDatabaseHas('email_campaign_recipients', [
            'email_campaign_id' => $campaign->id,
            'email' => 'german@example.com',
            'locale' => 'de',
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('email_campaign_recipients', [
            'email_campaign_id' => $campaign->id,
            'email' => 'english@example.com',
            'locale' => 'en',
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        Queue::assertPushed(DispatchCampaignEmails::class, function ($job) use ($campaign) {
            return $job->campaignId === $campaign->id;
        });
    }

    public function test_all_registered_customers_excludes_managers(): void
    {
        Queue::fake();

        $manager = $this->customer('manager@example.com', 'MANAGER');
        $this->customer('one@example.com', 'CLIENT', 'de');
        $this->customer('two@example.com', 'CLIENT', 'en');

        Livewire::actingAs($manager)
            ->test(EmailCampaigns::class)
            ->set('recipient_scope', 'all')
            ->set('language_mode', 'de')
            ->set('subject_de', 'An alle')
            ->set('heading_de', 'Neuigkeiten')
            ->set('body_de', 'Inhalt')
            ->call('prepareSend')
            ->assertSet('confirmRecipientCount', 2)
            ->call('confirmSend');

        $campaign = EmailCampaign::firstOrFail();

        $this->assertSame(2, $campaign->recipient_count);
        $this->assertDatabaseMissing('email_campaign_recipients', [
            'email' => 'manager@example.com',
        ]);
    }

    public function test_recipient_language_mode_sends_each_customer_their_language(): void
    {
        Mail::fake();

        $campaign = $this->campaignWithContent('recipient');
        $german = $this->customer('german@example.com', 'CLIENT', 'de');
        $english = $this->customer('english@example.com', 'CLIENT', 'en');

        $germanRecipient = $this->recipient($campaign, $german, 'de');
        $englishRecipient = $this->recipient($campaign, $english, 'en');

        (new SendCampaignEmail($germanRecipient->id))->handle();
        (new SendCampaignEmail($englishRecipient->id))->handle();

        Mail::assertSent(CampaignMail::class, function (CampaignMail $mail) {
            return $mail->hasTo('german@example.com')
                && $mail->locale === 'de'
                && str_contains($mail->render(), 'Deutsche Überschrift')
                && str_contains($mail->render(), 'Alle Rechte vorbehalten.');
        });

        Mail::assertSent(CampaignMail::class, function (CampaignMail $mail) {
            return $mail->hasTo('english@example.com')
                && $mail->locale === 'en'
                && str_contains($mail->render(), 'English heading')
                && str_contains($mail->render(), 'All rights reserved.');
        });

        $this->assertSame(EmailCampaignRecipient::STATUS_SENT, $germanRecipient->fresh()->status);
        $this->assertSame(EmailCampaignRecipient::STATUS_SENT, $englishRecipient->fresh()->status);
        $this->assertSame(2, $campaign->fresh()->sent_count);
        $this->assertSame(EmailCampaign::STATUS_COMPLETED, $campaign->fresh()->status);
    }

    public function test_fixed_language_mode_overrides_customer_preference(): void
    {
        Mail::fake();

        $campaign = $this->campaignWithContent('en');
        $german = $this->customer('german@example.com', 'CLIENT', 'de');
        $recipient = $this->recipient($campaign, $german, 'de');

        (new SendCampaignEmail($recipient->id))->handle();

        Mail::assertSent(CampaignMail::class, function (CampaignMail $mail) {
            return $mail->hasTo('german@example.com')
                && $mail->locale === 'en'
                && str_contains($mail->render(), 'English heading');
        });
    }

    public function test_retry_only_requeues_failed_recipients(): void
    {
        Queue::fake();

        $manager = $this->customer('manager@example.com', 'MANAGER');
        $campaign = $this->campaignWithContent('de');
        $campaign->update(['status' => EmailCampaign::STATUS_FAILED, 'recipient_count' => 2]);

        $sent = EmailCampaignRecipient::create([
            'email_campaign_id' => $campaign->id,
            'email' => 'sent@example.com',
            'locale' => 'de',
            'status' => EmailCampaignRecipient::STATUS_SENT,
            'sent_at' => now(),
        ]);

        $failed = EmailCampaignRecipient::create([
            'email_campaign_id' => $campaign->id,
            'email' => 'failed@example.com',
            'locale' => 'de',
            'status' => EmailCampaignRecipient::STATUS_FAILED,
            'error' => 'SMTP timeout',
        ]);

        Livewire::actingAs($manager)
            ->test(EmailCampaigns::class)
            ->call('retryCampaign', $campaign->id)
            ->assertHasNoErrors();

        $this->assertSame(EmailCampaignRecipient::STATUS_SENT, $sent->fresh()->status);
        $this->assertSame(EmailCampaignRecipient::STATUS_PENDING, $failed->fresh()->status);
        $this->assertNull($failed->fresh()->error);
        $this->assertSame(EmailCampaign::STATUS_QUEUED, $campaign->fresh()->status);

        Queue::assertPushed(DispatchCampaignEmails::class);

        Mail::fake();

        (new SendCampaignEmail($failed->id))->handle();

        Mail::assertSent(CampaignMail::class, 1);
        Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail) => $mail->hasTo('failed@example.com'));
        Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail) => $mail->hasTo('sent@example.com'));
    }

    public function test_large_campaigns_are_fanned_out_in_bounded_batches(): void
    {
        Queue::fake();

        $campaign = $this->campaignWithContent('de');

        $rows = [];
        $now = now();

        for ($i = 1; $i <= 250; $i++) {
            $rows[] = [
                'email_campaign_id' => $campaign->id,
                'email' => "customer{$i}@example.com",
                'locale' => 'de',
                'status' => EmailCampaignRecipient::STATUS_PENDING,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            EmailCampaignRecipient::insert($chunk);
        }

        (new DispatchCampaignEmails($campaign->id))->handle();

        Queue::assertPushed(SendCampaignEmail::class, 200);
        Queue::assertPushed(DispatchCampaignEmails::class, 1);

        $this->assertSame(
            50,
            $campaign->recipients()
                ->where('status', EmailCampaignRecipient::STATUS_PENDING)
                ->count()
        );
    }

    public function test_a_sent_recipient_is_never_emailed_twice(): void
    {
        Mail::fake();

        $campaign = $this->campaignWithContent('de');
        $recipient = EmailCampaignRecipient::create([
            'email_campaign_id' => $campaign->id,
            'email' => 'already-sent@example.com',
            'locale' => 'de',
            'status' => EmailCampaignRecipient::STATUS_SENT,
            'sent_at' => now(),
        ]);

        (new SendCampaignEmail($recipient->id))->handle();

        Mail::assertNothingSent();
    }

    public function test_recipient_mode_requires_both_language_versions(): void
    {
        $manager = $this->customer('manager@example.com', 'MANAGER');

        Livewire::actingAs($manager)
            ->test(EmailCampaigns::class)
            ->set('recipient_scope', 'all')
            ->set('language_mode', 'recipient')
            ->set('subject_de', 'Nur Deutsch')
            ->set('heading_de', 'Nur Deutsch')
            ->set('body_de', 'Nur Deutsch')
            ->call('prepareSend')
            ->assertHasErrors(['subject_en', 'heading_en', 'body_en'])
            ->assertSet('confirmingSend', false);
    }

    public function test_campaign_preview_uses_branded_layout_in_both_languages(): void
    {
        $campaign = $this->campaignWithContent('recipient');

        $german = (new CampaignMail($campaign, 'de'))->render();
        $english = (new CampaignMail($campaign, 'en'))->render();

        $this->assertStringContainsString('Deutsche Überschrift', $german);
        $this->assertStringContainsString('Alle Rechte vorbehalten.', $german);
        $this->assertStringContainsString('English heading', $english);
        $this->assertStringContainsString('All rights reserved.', $english);

        foreach ([$german, $english] as $html) {
            $this->assertMatchesRegularExpression('#https://[^"]+/images/logo-icon\.png#', $html);
            $this->assertStringContainsString('width="600"', $html);
            $this->assertStringContainsString('https://example.com/campaign-target', $html);
        }

        $this->assertSame('Deutscher Betreff', (new CampaignMail($campaign, 'de'))->envelope()->subject);
        $this->assertSame('English subject', (new CampaignMail($campaign, 'en'))->envelope()->subject);
    }

    protected function customer(string $email, string $role = 'CLIENT', ?string $language = null): User
    {
        return User::create([
            'email_address' => $email,
            'password' => 'secret-password',
            'account_role' => $role,
            'account_status' => 'ACTIVE',
            'email_language' => $language,
        ]);
    }

    protected function campaignWithContent(string $languageMode): EmailCampaign
    {
        return EmailCampaign::create([
            'language_mode' => $languageMode,
            'recipient_scope' => 'selected',
            'subject_de' => 'Deutscher Betreff',
            'subject_en' => 'English subject',
            'heading_de' => 'Deutsche Überschrift',
            'heading_en' => 'English heading',
            'body_de' => 'Deutscher Inhalt mit Details.',
            'body_en' => 'English content with details.',
            'action_text_de' => 'Mehr erfahren',
            'action_text_en' => 'Learn more',
            'action_url' => 'https://example.com/campaign-target',
            'status' => EmailCampaign::STATUS_SENDING,
        ]);
    }

    protected function recipient(
        EmailCampaign $campaign,
        User $user,
        string $locale
    ): EmailCampaignRecipient {
        return EmailCampaignRecipient::create([
            'email_campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'email' => $user->email_address,
            'locale' => $locale,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);
    }
}
