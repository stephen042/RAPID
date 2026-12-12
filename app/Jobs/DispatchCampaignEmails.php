<?php

namespace App\Jobs;

use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DispatchCampaignEmails implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * Number of recipient jobs created by a single fan-out run. Keeping this
     * bounded means very large campaigns never hit a worker timeout.
     */
    public int $chunkSize = 200;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $campaignId)
    {
    }

    /**
     * Fan the campaign out into one queued job per recipient.
     *
     * The HTTP request only dispatches this single job, so even very large
     * campaigns never send email inside the admin's request.
     */
    public function handle(): void
    {
        $campaign = EmailCampaign::find($this->campaignId);

        if (! $campaign) {
            return;
        }

        $campaign->update(['status' => EmailCampaign::STATUS_SENDING]);

        // Only pending rows are claimed here. Rows already marked queued are
        // left to their individual jobs, so a fan-out run never re-queues them.
        $recipients = $campaign->recipients()
            ->where('status', EmailCampaignRecipient::STATUS_PENDING)
            ->orderBy('id')
            ->limit($this->chunkSize)
            ->get();

        foreach ($recipients as $recipient) {
            $recipient->update(['status' => EmailCampaignRecipient::STATUS_QUEUED]);

            SendCampaignEmail::dispatch($recipient->id);
        }

        $campaign->syncStatus();

        // Continue with the next batch when the campaign is very large.
        if ($campaign->recipients()
            ->where('status', EmailCampaignRecipient::STATUS_PENDING)
            ->exists()) {
            self::dispatch($this->campaignId);
        }
    }

    /**
     * Make the campaign visible as failed if the fan-out job itself dies.
     */
    public function failed(?Throwable $exception): void
    {
        $campaign = EmailCampaign::find($this->campaignId);

        if (! $campaign) {
            return;
        }

        $campaign->syncStatus();

        if ($campaign->status === EmailCampaign::STATUS_SENDING) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_FAILED,
                'completed_at' => now(),
            ]);
        }
    }
}
