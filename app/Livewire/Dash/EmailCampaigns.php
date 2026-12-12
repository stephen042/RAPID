<?php

namespace App\Livewire\Dash;

use App\Jobs\DispatchCampaignEmails;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\Shipment;
use App\Support\EmailLanguage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Throwable;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class EmailCampaigns extends Component
{
    use WithPagination;

    /**
     * Maximum number of customer search results returned to the browser.
     */
    private const SEARCH_LIMIT = 10;

    /**
     * Maximum number of unique email groups scanned before the final page of
     * search results is built.
     */
    private const SEARCH_SCAN_LIMIT = 50;

    #[Layout('layouts.dash')]
    #[Title('Email Campaigns')]

    public bool $showForm = false;

    public ?int $editingCampaignId = null;

    public string $language_mode = 'recipient';

    public string $recipient_scope = 'selected';

    /** @var array<int, string> Normalized recipient email addresses. */
    public array $selected_recipients = [];

    public string $recipient_search = '';

    public ?string $subject_de = '';

    public ?string $subject_en = '';

    public ?string $heading_de = '';

    public ?string $heading_en = '';

    public ?string $body_de = '';

    public ?string $body_en = '';

    public ?string $action_text_de = '';

    public ?string $action_text_en = '';

    public ?string $action_url = '';

    public bool $showPreview = false;

    public ?string $previewHtml = null;

    public string $preview_locale = 'de';

    public bool $confirmingSend = false;

    public int $confirmRecipientCount = 0;

    public function mount(): void
    {
        $this->authorizeManager();
        $this->preview_locale = app(EmailLanguage::class)->default();
    }

    public function boot(): void
    {
        // Runs on every Livewire request, including actions.
        $this->authorizeManager();
    }

    public function startCreating(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->resetForm();
    }

    public function editCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::findOrFail($campaignId);

        if ($campaign->status !== EmailCampaign::STATUS_DRAFT) {
            $this->addError('campaign', 'Only draft campaigns can be edited.');

            return;
        }

        $this->editingCampaignId = $campaign->id;
        $this->language_mode = $campaign->language_mode ?: 'recipient';
        $this->recipient_scope = $campaign->recipient_scope ?: 'selected';
        $this->selected_recipients = $campaign->selected_recipient_ids ?: [];
        $this->selected_recipients = $this->selectedRecipientEmails();
        $this->subject_de = $campaign->subject_de;
        $this->subject_en = $campaign->subject_en;
        $this->heading_de = $campaign->heading_de;
        $this->heading_en = $campaign->heading_en;
        $this->body_de = $campaign->body_de;
        $this->body_en = $campaign->body_en;
        $this->action_text_de = $campaign->action_text_de;
        $this->action_text_en = $campaign->action_text_en;
        $this->action_url = $campaign->action_url;
        $this->showForm = true;
        $this->showPreview = false;
        $this->previewHtml = null;
        $this->confirmingSend = false;
        $this->resetValidation();
    }

    /**
     * Select every eligible customer in the database. This uses the "all"
     * scope instead of sending thousands of ids to the browser, so it stays
     * fast even with a very large customer base.
     */
    public function selectAllCustomers(): void
    {
        $this->authorizeManager();

        $this->recipient_scope = 'all';
        $this->recipient_search = '';
        $this->selected_recipients = [];
        $this->resetValidation('recipients');
    }

    /**
     * Add one searched shipment recipient to the selection without losing
     * previous selections. Emails are normalized and de-duplicated.
     */
    public function addRecipient(string $email): void
    {
        $this->authorizeManager();

        $email = $this->normalizeEmail($email);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addError('recipients', 'That email address is not valid.');

            return;
        }

        $exists = Shipment::query()
            ->whereRaw('LOWER(TRIM(recipient_email)) = ?', [$email])
            ->exists();

        if (! $exists) {
            $this->addError('recipients', 'That shipment recipient is no longer available.');

            return;
        }

        // Adding an individual recipient always switches back to a hand-picked
        // selection; "all recipients" is a separate mode.
        if ($this->recipient_scope === 'all') {
            $this->recipient_scope = 'selected';
            $this->selected_recipients = [];
        }

        $emails = $this->selectedRecipientEmails();

        if (! in_array($email, $emails, true)) {
            $emails[] = $email;
        }

        $this->selected_recipients = array_values(array_unique($emails));
        $this->resetValidation('recipients');
    }

    /**
     * Remove one selected recipient from the chips.
     */
    public function removeRecipient(string $email): void
    {
        $this->authorizeManager();

        $email = $this->normalizeEmail($email);

        $this->selected_recipients = array_values(array_filter(
            $this->selectedRecipientEmails(),
            fn (string $selected) => $selected !== $email
        ));

        $this->resetValidation('recipients');
    }

    public function clearSelectedCustomers(): void
    {
        $this->authorizeManager();

        $this->recipient_scope = 'selected';
        $this->selected_recipients = [];
        $this->recipient_search = '';
        $this->resetValidation('recipients');
    }

    public function saveDraft(): void
    {
        $this->validate([
            'language_mode' => ['required', Rule::in(['recipient', 'de', 'en'])],
            'recipient_scope' => ['required', Rule::in(['selected', 'all'])],
            'selected_recipients' => ['array'],
            'selected_recipients.*' => ['string', 'email', 'max:255'],
        ]);

        $campaign = $this->persistCampaign(EmailCampaign::STATUS_DRAFT);
        $this->editingCampaignId = $campaign->id;

        session()->flash('message', 'Draft saved successfully.');
    }

    public function preview(): void
    {
        $locale = $this->preview_locale === 'en' ? 'en' : 'de';

        $this->validate([
            "subject_{$locale}" => ['required', 'string', 'max:255'],
            "heading_{$locale}" => ['required', 'string', 'max:255'],
            "body_{$locale}" => ['required', 'string', 'max:20000'],
        ]);

        $campaign = new EmailCampaign($this->campaignAttributes());
        $campaign->created_by = Auth::id();

        $this->previewHtml = (new CampaignMail(
            $campaign,
            $locale,
            Auth::user()->email_address,
            Auth::user()->display_name
        ))->render();

        $this->showPreview = true;
    }

    public function closePreview(): void
    {
        $this->showPreview = false;
        $this->previewHtml = null;
    }

    public function prepareSend(): void
    {
        if (! $this->validateCampaign()) {
            return;
        }

        $records = $this->recipientRecords();

        if (count($records) === 0) {
            $this->addError('recipients', 'Please select at least one valid customer recipient.');

            return;
        }

        $this->confirmRecipientCount = count($records);
        $this->confirmingSend = true;
    }

    public function cancelSend(): void
    {
        $this->confirmingSend = false;
        $this->confirmRecipientCount = 0;
    }

    public function confirmSend(): void
    {
        if (! $this->confirmingSend) {
            return;
        }

        if (! $this->validateCampaign()) {
            $this->confirmingSend = false;

            return;
        }

        $records = $this->recipientRecords();

        if (count($records) === 0) {
            $this->confirmingSend = false;
            $this->addError('recipients', 'Please select at least one valid customer recipient.');

            return;
        }

        $campaign = DB::transaction(function () use ($records) {
            $campaign = $this->persistCampaign(EmailCampaign::STATUS_QUEUED);

            // A draft is being sent for the first time, so any stale delivery
            // rows from an earlier attempt are cleared before re-queuing.
            $campaign->recipients()->delete();

            $now = now();
            $languages = app(EmailLanguage::class);

            foreach (array_chunk($records, 500) as $chunk) {
                $rows = [];

                foreach ($chunk as $record) {
                    $locale = $campaign->usesFixedLanguage()
                        ? $campaign->language_mode
                        : $languages->forEmail($record['email']);

                    $rows[] = [
                        'email_campaign_id' => $campaign->id,
                        // Shipment recipients are not required to have a user account.
                        'user_id' => null,
                        'email' => $record['email'],
                        'locale' => $locale,
                        'status' => EmailCampaignRecipient::STATUS_PENDING,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                EmailCampaignRecipient::insert($rows);
            }

            $campaign->update([
                'recipient_count' => count($records),
                'sent_count' => 0,
                'failed_count' => 0,
                'queued_at' => $now,
                'completed_at' => null,
            ]);

            return $campaign;
        });

        // The request only dispatches one job. That job fans out individual
        // recipient jobs, so no email is sent inside this HTTP request.
        try {
            DispatchCampaignEmails::dispatch($campaign->id);
        } catch (Throwable $exception) {
            report($exception);

            $campaign->update(['status' => EmailCampaign::STATUS_FAILED]);

            $this->resetForm();
            $this->resetPage();
            $this->addError(
                'campaign',
                'The campaign was saved, but it could not be queued. Use Resume to try again.'
            );

            return;
        }

        $this->resetForm();
        $this->resetPage();

        session()->flash(
            'message',
            'Campaign queued for ' . count($records) . ' recipient(s). Emails will be sent in the background.'
        );
    }

    public function retryCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::findOrFail($campaignId);

        $failed = $campaign->recipients()
            ->where('status', EmailCampaignRecipient::STATUS_FAILED)
            ->count();

        $pending = $campaign->recipients()
            ->where('status', EmailCampaignRecipient::STATUS_PENDING)
            ->count();

        if ($failed === 0 && $pending === 0) {
            session()->flash('message', 'There are no failed or pending recipients to retry.');
            $campaign->syncStatus();

            return;
        }

        DB::transaction(function () use ($campaign) {
            // Only failed rows are reset. Successful recipients are never
            // re-queued, so retrying cannot send duplicates.
            $campaign->recipients()
                ->where('status', EmailCampaignRecipient::STATUS_FAILED)
                ->update([
                    'status' => EmailCampaignRecipient::STATUS_PENDING,
                    'error' => null,
                ]);

            $campaign->update([
                'status' => EmailCampaign::STATUS_QUEUED,
                'completed_at' => null,
            ]);
        });

        try {
            DispatchCampaignEmails::dispatch($campaign->id);
        } catch (Throwable $exception) {
            report($exception);

            $campaign->update(['status' => EmailCampaign::STATUS_FAILED]);

            $this->addError('campaign', 'The campaign could not be queued. Please try again.');

            return;
        }

        session()->flash(
            'message',
            'Failed and pending recipients have been queued again. Successful recipients were not re-sent.'
        );
    }

    public function render()
    {
        $campaigns = EmailCampaign::query()
            ->withCount([
                'recipients as sent_recipients' => fn ($query) => $query->where('status', EmailCampaignRecipient::STATUS_SENT),
                'recipients as failed_recipients' => fn ($query) => $query->where('status', EmailCampaignRecipient::STATUS_FAILED),
                'recipients as pending_recipients' => fn ($query) => $query->whereIn('status', [
                    EmailCampaignRecipient::STATUS_PENDING,
                    EmailCampaignRecipient::STATUS_QUEUED,
                    EmailCampaignRecipient::STATUS_SENDING,
                ]),
            ])
            ->latest()
            ->paginate(10);

        $search = trim($this->recipient_search);

        // Search results come from the shipments table and are de-duplicated
        // by normalized recipient email before reaching the browser.
        $customers = $this->recipient_scope === 'selected' && $search !== ''
            ? $this->searchRecipients()
            : [];

        $selectedCustomers = $this->selectedRecipients();
        $allRecipientCount = $this->allRecipientCount();

        return view('livewire.dash.email-campaigns', [
            'campaigns' => $campaigns,
            'customers' => $customers,
            'selectedCustomers' => $selectedCustomers,
            'selectedCount' => $this->recipient_scope === 'all'
                ? $allRecipientCount
                : count($selectedCustomers),
            'allRecipientCount' => $allRecipientCount,
            'searchActive' => $search !== '',
            'searchLimit' => self::SEARCH_LIMIT,
        ]);
    }

    /**
     * Validate all content required for the selected language mode.
     */
    protected function validateCampaign(): bool
    {
        $this->validate($this->campaignRules());

        if ($this->hasActionText() && blank($this->action_url)) {
            $this->addError('action_url', 'Please provide a URL when a button label is set.');

            return false;
        }

        return true;
    }

    /**
     * Build validation rules for the current language mode.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function campaignRules(): array
    {
        $rules = [
            'language_mode' => ['required', Rule::in(['recipient', 'de', 'en'])],
            'recipient_scope' => ['required', Rule::in(['selected', 'all'])],
            'selected_recipients' => ['array'],
            'selected_recipients.*' => ['string', 'email', 'max:255'],
            'action_url' => ['nullable', 'url', 'max:2048'],
        ];

        $locales = $this->language_mode === 'recipient'
            ? ['de', 'en']
            : [$this->language_mode];

        foreach ($locales as $locale) {
            $rules["subject_{$locale}"] = ['required', 'string', 'max:255'];
            $rules["heading_{$locale}"] = ['required', 'string', 'max:255'];
            $rules["body_{$locale}"] = ['required', 'string', 'max:20000'];
            $rules["action_text_{$locale}"] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    /**
     * Persist the campaign as a draft or queue it for sending.
     */
    protected function persistCampaign(string $status): EmailCampaign
    {
        $attributes = $this->campaignAttributes();
        $attributes['status'] = $status;

        if ($this->editingCampaignId) {
            $campaign = EmailCampaign::findOrFail($this->editingCampaignId);

            if ($campaign->status !== EmailCampaign::STATUS_DRAFT) {
                abort(403, 'Only draft campaigns can be edited or sent.');
            }

            $campaign->update($attributes);

            return $campaign;
        }

        $attributes['created_by'] = Auth::id();

        return EmailCampaign::create($attributes);
    }

    /**
     * Map the form state to campaign attributes.
     *
     * @return array<string, mixed>
     */
    protected function campaignAttributes(): array
    {
        return [
            'language_mode' => $this->language_mode,
            'recipient_scope' => $this->recipient_scope,
            'selected_recipient_ids' => $this->recipient_scope === 'selected'
                ? $this->selectedRecipientEmails()
                : null,
            'subject_de' => $this->nullable($this->subject_de),
            'subject_en' => $this->nullable($this->subject_en),
            'heading_de' => $this->nullable($this->heading_de),
            'heading_en' => $this->nullable($this->heading_en),
            'body_de' => $this->nullable($this->body_de),
            'body_en' => $this->nullable($this->body_en),
            'action_text_de' => $this->nullable($this->action_text_de),
            'action_text_en' => $this->nullable($this->action_text_en),
            'action_url' => $this->nullable($this->action_url),
        ];
    }

    /**
     * Selected recipient emails, normalized and de-duplicated.
     *
     * @return array<int, string>
     */
    protected function selectedRecipientEmails(): array
    {
        return collect($this->selected_recipients)
            ->map(fn ($email) => $this->normalizeEmail((string) $email))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Resolve the shipment recipients that would receive the campaign.
     *
     * @return array<int, array{email: string, name: string}>
     */
    protected function recipientRecords(): array
    {
        if ($this->recipient_scope === 'all') {
            return $this->allRecipientRecords();
        }

        return $this->recipientDetailsFor($this->selectedRecipientEmails());
    }

    protected function allRecipientCount(): int
    {
        $row = Shipment::query()
            ->whereNotNull('recipient_email')
            ->whereRaw("TRIM(recipient_email) <> ''")
            ->where('recipient_email', 'like', '%_@_%._%')
            ->where('recipient_email', 'not like', '% %')
            ->where('recipient_email', 'not like', '%@%@%')
            ->selectRaw('COUNT(DISTINCT LOWER(TRIM(recipient_email))) as aggregate')
            ->first();

        return (int) ($row->aggregate ?? 0);
    }

    /**
     * Selected shipment recipients for the chips, in selection order.
     *
     * @return array<int, array{email: string, name: string}>
     */
    protected function selectedRecipients(): array
    {
        return $this->recipientDetailsFor($this->selectedRecipientEmails());
    }

    /**
     * Server-side search directly against shipment recipients. Results are
     * grouped by normalized email so a customer with several shipments only
     * appears once. Only a small page is returned to the browser.
     *
     * @return array<int, array{email: string, name: string}>
     */
    protected function searchRecipients(): array
    {
        $term = trim($this->recipient_search);

        if ($term === '') {
            return [];
        }

        $like = '%' . $term . '%';

        $emails = Shipment::query()
            ->selectRaw('LOWER(TRIM(recipient_email)) as normalized_email')
            ->selectRaw('MAX(id) as latest_id')
            ->whereNotNull('recipient_email')
            ->whereRaw("TRIM(recipient_email) <> ''")
            ->where(function ($query) use ($like) {
                $query->where('recipient_email', 'like', $like)
                    ->orWhere('recipient_name', 'like', $like);
            })
            ->groupByRaw('LOWER(TRIM(recipient_email))')
            ->orderByDesc('latest_id')
            ->limit(self::SEARCH_SCAN_LIMIT)
            ->pluck('normalized_email');

        $valid = $emails
            ->map(fn ($email) => $this->normalizeEmail((string) $email))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->take(self::SEARCH_LIMIT)
            ->values()
            ->all();

        return $this->recipientDetailsFor($valid);
    }

    /**
     * Resolve unique shipment recipients for the given email addresses.
     *
     * The latest shipment for each normalized email supplies the display name.
     *
     * @param array<int, string> $emails
     * @return array<int, array{email: string, name: string}>
     */
    protected function recipientDetailsFor(array $emails): array
    {
        $keys = collect($emails)
            ->map(fn ($email) => $this->normalizeEmail((string) $email))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();

        if (count($keys) === 0) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($keys), '?'));

        $shipments = Shipment::query()
            ->whereRaw("LOWER(TRIM(recipient_email)) IN ($placeholders)", $keys)
            ->orderByDesc('id')
            ->get(['recipient_email', 'recipient_name']);

        $details = [];

        foreach ($shipments as $shipment) {
            $email = $this->normalizeEmail($shipment->recipient_email);

            if (isset($details[$email])) {
                continue;
            }

            $details[$email] = [
                'email' => $email,
                'name' => $this->recipientName($shipment->recipient_name, $email),
            ];
        }

        return collect($keys)
            ->map(fn (string $email) => $details[$email] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * All unique valid shipment recipients, used by the "select all" scope.
     *
     * @return array<int, array{email: string, name: string}>
     */
    protected function allRecipientRecords(): array
    {
        $records = [];

        $rows = Shipment::query()
            ->selectRaw('LOWER(TRIM(recipient_email)) as normalized_email')
            ->selectRaw('MAX(recipient_name) as recipient_name')
            ->whereNotNull('recipient_email')
            ->whereRaw("TRIM(recipient_email) <> ''")
            ->where('recipient_email', 'like', '%_@_%._%')
            ->where('recipient_email', 'not like', '% %')
            ->where('recipient_email', 'not like', '%@%@%')
            ->groupByRaw('LOWER(TRIM(recipient_email))')
            ->orderBy('normalized_email')
            ->cursor();

        foreach ($rows as $row) {
            $email = $this->normalizeEmail($row->normalized_email);

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $records[] = [
                'email' => $email,
                'name' => $this->recipientName($row->recipient_name, $email),
            ];
        }

        return $records;
    }

    /**
     * Normalize an email address for de-duplication.
     */
    protected function normalizeEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    /**
     * Use the shipment recipient name, or derive a readable fallback.
     */
    protected function recipientName(?string $name, string $email): string
    {
        $name = is_string($name) ? trim($name) : '';

        if ($name !== '') {
            return $name;
        }

        $localPart = Str::before($email, '@');
        $derived = trim(str_replace(['.', '_', '-'], ' ', $localPart));

        return $derived !== '' ? Str::headline($derived) : $email;
    }

    protected function hasActionText(): bool
    {
        return filled($this->action_text_de) || filled($this->action_text_en);
    }

    protected function nullable(?string $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === '' ? null : $value;
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingCampaignId = null;
        $this->language_mode = 'recipient';
        $this->recipient_scope = 'selected';
        $this->selected_recipients = [];
        $this->recipient_search = '';
        $this->subject_de = '';
        $this->subject_en = '';
        $this->heading_de = '';
        $this->heading_en = '';
        $this->body_de = '';
        $this->body_en = '';
        $this->action_text_de = '';
        $this->action_text_en = '';
        $this->action_url = '';
        $this->showPreview = false;
        $this->previewHtml = null;
        $this->confirmingSend = false;
        $this->confirmRecipientCount = 0;
        $this->resetValidation();
    }

    protected function authorizeManager(): void
    {
        abort_unless(Auth::user()?->account_role === 'MANAGER', 403);
    }
}
