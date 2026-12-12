<?php

namespace App\Jobs;

use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendCampaignEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Retry transient mail transport failures a few times.
     */
    public int $tries = 3;

    public int $backoff = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $recipientId)
    {
    }

    /**
     * Send one campaign email to one recipient.
     */
    public function handle(): void
    {
        $recipient = EmailCampaignRecipient::query()
            ->with('campaign')
            ->find($this->recipientId);

        if (! $recipient || ! $recipient->campaign) {
            return;
        }

        // Never send the same recipient row twice.
        if ($recipient->status === EmailCampaignRecipient::STATUS_SENT) {
            return;
        }

        // Protect against two workers picking up the same recipient row.
        $lock = Cache::lock('email-campaign-recipient-' . $recipient->id, 120);

        if (! $lock->get()) {
            return;
        }

        try {
            $campaign = $recipient->campaign;
            $locale = $campaign->usesFixedLanguage()
                ? $campaign->language_mode
                : app(\App\Support\EmailLanguage::class)->forEmail($recipient->email);

            $recipient->update([
                'status' => EmailCampaignRecipient::STATUS_SENDING,
                'locale' => $locale,
                'error' => null,
            ]);

            Mail::to($recipient->email)
                ->locale($locale)
                ->send(new CampaignMail(
                    $campaign,
                    $locale,
                    $recipient->email,
                    $this->recipientNameFor($recipient->email)
                ));

            $recipient->update([
                'status' => EmailCampaignRecipient::STATUS_SENT,
                'locale' => $locale,
                'sent_at' => now(),
                'error' => null,
            ]);

            $campaign->syncStatus();
        } finally {
            $lock->release();
        }
    }

    /**
     * Resolve the latest shipment recipient name for personalization.
     */
    protected function recipientNameFor(string $email): ?string
    {
        $email = mb_strtolower(trim($email));

        if ($email === '') {
            return null;
        }

        $shipment = Shipment::query()
            ->whereRaw('LOWER(TRIM(recipient_email)) = ?', [$email])
            ->orderByDesc('id')
            ->first(['recipient_name']);

        return $shipment?->recipient_name;
    }

    /**
     * Mark the recipient as failed once all retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        $recipient = EmailCampaignRecipient::query()
            ->with('campaign')
            ->find($this->recipientId);

        if (! $recipient || $recipient->status === EmailCampaignRecipient::STATUS_SENT) {
            return;
        }

        $recipient->update([
            'status' => EmailCampaignRecipient::STATUS_FAILED,
            'error' => Str::limit(
                $exception?->getMessage() ?: 'The email could not be delivered.',
                1000
            ),
        ]);

        $recipient->campaign?->syncStatus();
    }
}
