<?php

namespace App\Livewire\Dash;

use App\Jobs\DispatchCampaignEmails;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\Shipment;
use App\Models\User;
use App\Support\EmailLanguage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    #[Layout('layouts.dash')]
    #[Title('Email Campaigns')]

    public bool $showForm = false;

    public ?int $editingCampaignId = null;

    public string $language_mode = 'recipient';

    public string $recipient_scope = 'selected';

    /** @var array<int, int> */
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
     * Add one searched customer to the selection without losing previous
     * selections. Duplicate ids are ignored.
     */
    public function addRecipient(int $userId): void
    {
        $this->authorizeManager();

        $user = User::query()
            ->where('account_role', 'CLIENT')
            ->find($userId);

        if (! $user) {
            $this->addError('recipients', 'That customer is no longer available.');

            return;
        }

        // Adding an individual customer always switches back to a hand-picked
        // selection; "all customers" is a separate mode.
        if ($this->recipient_scope === 'all') {
            $this->recipient_scope = 'selected';
            $this->selected_recipients = [];
        }

        $ids = $this->selectedRecipientIds();
        $id = (int) $user->id;

        if (! in_array($id, $ids, true)) {
            $ids[] = $id;
        }

        $this->selected_recipients = array_values($ids);
        $this->resetValidation('recipients');
    }

    /**
     * Remove one selected customer from the chips.
     */
    public function removeRecipient(int $userId): void
    {
        $this->authorizeManager();

        $this->selected_recipients = array_values(array_filter(
            $this->selectedRecipientIds(),
            fn (int $id) => $id !== $userId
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
            'selected_recipients.*' => [
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('account_role', 'CLIENT')->whereNull('deleted_at')
                ),
            ],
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
            Auth::user()->email_address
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
                        'user_id' => $record['user_id'],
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

        // Results are only queried while the admin is searching, and only a
        // small page is returned. Selected customers are loaded separately so
        // changing the search never drops an earlier selection.
        $customers = $this->recipient_scope === 'selected' && $search !== ''
            ? $this->customersQuery()->get(['id', 'email_address', 'email_language'])
            : collect();

        $selectedUsers = $this->selectedCustomers();
        $names = $this->customerNames($customers->merge($selectedUsers));

        return view('livewire.dash.email-campaigns', [
            'campaigns' => $campaigns,
            'customers' => $this->customerRows($customers, $names),
            'selectedCustomers' => $this->customerRows($selectedUsers, $names),
            'selectedCount' => $this->selectedCount(),
            'allRecipientCount' => $this->allRecipientCount(),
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
            'selected_recipients.*' => [
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('account_role', 'CLIENT')->whereNull('deleted_at')
                ),
            ],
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
                ? $this->selectedRecipientIds()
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
     * Selected customer ids, cleaned and de-duplicated.
     *
     * @return array<int, int>
     */
    protected function selectedRecipientIds(): array
    {
        return collect($this->selected_recipients)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Resolve the customers that would receive the campaign.
     *
     * @return array<int, array{user_id: int, email: string}>
     */
    protected function recipientRecords(): array
    {
        $query = User::query()->where('account_role', 'CLIENT');

        if ($this->recipient_scope === 'selected') {
            $ids = $this->selectedRecipientIds();

            if (count($ids) === 0) {
                return [];
            }

            $query->whereIn('id', $ids);
        }

        $records = [];

        foreach ($query->orderBy('id')->get(['id', 'email_address']) as $user) {
            $email = trim((string) $user->email_address);

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $key = mb_strtolower($email);

            if (isset($records[$key])) {
                continue;
            }

            $records[$key] = [
                'user_id' => (int) $user->id,
                'email' => $email,
            ];
        }

        return array_values($records);
    }

    protected function selectedCount(): int
    {
        if ($this->recipient_scope === 'all') {
            return $this->allRecipientCount();
        }

        $ids = $this->selectedRecipientIds();

        if (count($ids) === 0) {
            return 0;
        }

        return User::query()
            ->where('account_role', 'CLIENT')
            ->whereIn('id', $ids)
            ->count();
    }

    protected function allRecipientCount(): int
    {
        return User::query()
            ->where('account_role', 'CLIENT')
            ->whereNotNull('email_address')
            ->where('email_address', '<>', '')
            ->count();
    }

    /**
     * Customers selected by hand, kept in the order they were added.
     */
    protected function selectedCustomers()
    {
        $ids = $this->selectedRecipientIds();

        if (count($ids) === 0) {
            return collect();
        }

        $users = User::query()
            ->where('account_role', 'CLIENT')
            ->whereIn('id', $ids)
            ->get(['id', 'email_address', 'email_language'])
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $users->get($id))
            ->filter()
            ->values();
    }

    /**
     * Server-side customer search. A small page is returned to the browser,
     * so the admin can search a very large customer base safely.
     */
    protected function customersQuery()
    {
        $term = trim($this->recipient_search);

        return User::query()
            ->where('account_role', 'CLIENT')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . $term . '%';

                $query->where(function ($query) use ($like) {
                    $query->where('email_address', 'like', $like)
                        ->orWhereIn('email_address', Shipment::query()
                            ->select('recipient_email')
                            ->whereNotNull('recipient_email')
                            ->where('recipient_name', 'like', $like));
                });
            })
            ->orderBy('email_address')
            ->limit(self::SEARCH_LIMIT);
    }

    /**
     * Load names recorded on shipments in one query, keyed by lower-case email.
     *
     * @return array<string, string>
     */
    protected function customerNames($users): array
    {
        $emails = collect($users)
            ->pluck('email_address')
            ->filter()
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            return [];
        }

        return Shipment::query()
            ->whereIn('recipient_email', $emails->all())
            ->whereNotNull('recipient_name')
            ->orderByDesc('id')
            ->get(['recipient_email', 'recipient_name'])
            ->unique(fn ($shipment) => mb_strtolower((string) $shipment->recipient_email))
            ->mapWithKeys(fn ($shipment) => [
                mb_strtolower((string) $shipment->recipient_email) => $shipment->recipient_name,
            ])
            ->all();
    }

    /**
     * Shape customers for the selector chips and search results.
     *
     * @return array<int, array{id: int, email: string, name: string, language: ?string}>
     */
    protected function customerRows($users, array $names): array
    {
        return collect($users)
            ->map(function ($user) use ($names) {
                $email = (string) $user->email_address;

                return [
                    'id' => (int) $user->id,
                    'email' => $email,
                    'name' => $names[mb_strtolower($email)] ?? $user->display_name,
                    'language' => $user->email_language,
                ];
            })
            ->values()
            ->all();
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
