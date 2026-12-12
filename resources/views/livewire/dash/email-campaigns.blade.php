<div class="col-lg-8 col-xl-9">
    <!-- Title -->
    <div class="d-flex align-items-center mb-3">
        <h1 class="h5 d-flex align-items-center mb-0 fw-light">
            <i class="bx bx-send me-2"></i>Email Campaigns
        </h1>

        <!-- Responsive sidebar toggler -->
        <button class="btn btn-primary btn-sm d-lg-none rounded-3 flex-shrink-0 ms-auto" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar" aria-controls="offcanvasSidebar">
            <i class="fas fa-sliders-h"></i> Menu
        </button>
    </div>

    <div class="row g-3">
        @if (session()->has('message'))
            <div class="col-12">
                <div class="alert alert-secondary border border-secondary border-dashed mb-0 rounded-4 alert-dismissible fade show"
                    role="alert">
                    <strong>Feedback!</strong> {{ session('message') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="col-12">
                <div class="alert alert-danger border border-danger border-dashed mb-0 rounded-4">
                    <strong class="d-block mb-1">Please review the following:</strong>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @unless ($showForm)
            <div class="col-12">
                <div class="card rounded-4 shadow border border-dashed">
                    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center gap-3">
                        <div class="me-md-auto">
                            <h5 class="mb-1">Send a branded email to your customers</h5>
                            <p class="text-body-secondary mb-0">
                                Compose once, choose recipients, and let the queue deliver each email individually.
                            </p>
                        </div>
                        <button type="button" class="btn btn-primary rounded-4 d-inline-flex align-items-center"
                            wire:click="startCreating">
                            <i class="bx bx-plus me-2"></i>New campaign
                        </button>
                    </div>
                </div>
            </div>
        @endunless

        @if ($showForm)
            <div class="col-12">
                <div class="card rounded-4 shadow border border-dashed">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center mb-4">
                            <h5 class="mb-0">{{ $editingCampaignId ? 'Edit draft campaign' : 'New campaign' }}</h5>
                            <button type="button" class="btn btn-sm btn-light rounded-3 ms-auto" wire:click="cancelForm">
                                <i class="bx bx-x"></i> Close
                            </button>
                        </div>

                        <!-- Recipients -->
                        <div class="mb-4">
                            <div class="d-flex align-items-center mb-3">
                                <h6 class="text-uppercase small text-body-secondary mb-0">1. Recipients</h6>
                                <span class="badge bg-primary ms-auto">{{ $selectedCount }} selected</span>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <button type="button" class="btn btn-sm btn-light border rounded-3"
                                    wire:click="selectAllCustomers">
                                    <i class="bx bx-group me-1"></i> Select all customers
                                    ({{ $allRecipientCount }})
                                </button>
                                <button type="button" class="btn btn-sm btn-light border rounded-3"
                                    wire:click="clearSelectedCustomers">
                                    <i class="bx bx-x me-1"></i> Clear selection
                                </button>
                            </div>

                            @if ($recipient_scope === 'all')
                                <div class="alert alert-light border border-dashed rounded-4 mb-0">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bx bx-check-circle text-success fs-5"></i>
                                        <div>
                                            <span class="d-block fw-semibold">All {{ $allRecipientCount }} eligible customers selected</span>
                                            <span class="d-block small text-body-secondary">
                                                Every unique valid recipient email in the shipments table will
                                                receive this campaign, not only the recipients in the current search.
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="mb-3">
                                    <label class="form-label text-uppercase small" for="recipient_search">
                                        Search customers
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-body"><i class="bx bx-search"></i></span>
                                        <input id="recipient_search" type="search"
                                            class="form-control border border-dashed @error('recipients') is-invalid @enderror"
                                            placeholder="Type a customer name or email address..."
                                            wire:model.live.debounce.250ms="recipient_search" autocomplete="off">
                                    </div>

                                    @if ($searchActive)
                                        <div class="border border-dashed rounded-4 mt-2 overflow-auto"
                                            style="max-height: 280px;">
                                            @forelse ($customers as $customer)
                                                @php $isSelected = in_array($customer['email'], $selected_recipients, true); @endphp
                                                <button type="button"
                                                    class="btn btn-link text-decoration-none text-start w-100 px-3 py-2 border-bottom rounded-0 d-flex align-items-center gap-2 {{ $isSelected ? 'bg-light' : '' }}"
                                                    wire:key="customer-search-{{ md5($customer['email']) }}"
                                                    @if ($isSelected) disabled
                                                    @else
                                                        wire:click="addRecipient(@js($customer['email']))" @endif>
                                                    <span
                                                        class="avatar avatar-xs bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                        style="width: 34px; height: 34px;">
                                                        {{ mb_strtoupper(mb_substr($customer['name'], 0, 1)) }}
                                                    </span>
                                                    <span class="text-truncate">
                                                        <span
                                                            class="d-block fw-semibold text-body text-truncate">{{ $customer['name'] }}</span>
                                                        <span
                                                            class="d-block small text-body-secondary text-truncate">{{ $customer['email'] }}</span>
                                                    </span>
                                                    <span class="ms-auto flex-shrink-0">
                                                        @if ($isSelected)
                                                            <i class="bx bx-check-circle text-success fs-5"></i>
                                                        @else
                                                            <i class="bx bx-plus-circle text-primary fs-5"></i>
                                                        @endif
                                                    </span>
                                                </button>
                                            @empty
                                                <p class="text-body-secondary small mb-0 px-3 py-4 text-center">
                                                    No customers matched “{{ $recipient_search }}”.
                                                </p>
                                            @endforelse
                                        </div>

                                        @if (count($customers) >= $searchLimit)
                                            <div class="form-text mt-1">
                                                Showing the first {{ $searchLimit }} matches. Keep typing to
                                                narrow the list.
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @forelse ($selectedCustomers as $customer)
                                        <span
                                            class="badge bg-light text-body border rounded-pill d-inline-flex align-items-center gap-2 py-2 px-3"
                                            wire:key="selected-customer-{{ md5($customer['email']) }}">
                                            <span class="text-start">
                                                <span class="d-block fw-semibold">{{ $customer['name'] }}</span>
                                                <span class="d-block small text-body-secondary">{{ $customer['email'] }}</span>
                                            </span>
                                            <button type="button"
                                                class="btn btn-sm btn-link text-danger p-0 ms-1 flex-shrink-0"
                                                wire:click="removeRecipient(@js($customer['email']))"
                                                title="Remove {{ $customer['email'] }}"
                                                aria-label="Remove {{ $customer['email'] }}">
                                                <i class="bx bx-x fs-5"></i>
                                            </button>
                                        </span>
                                    @empty
                                        <p class="small text-body-secondary mb-0">
                                            No customers selected yet. Search above to add customers.
                                        </p>
                                    @endforelse
                                </div>
                            @endif

                            <p class="small text-body-secondary mb-0 mt-2">
                                <strong>{{ $selectedCount }}</strong> recipient(s) selected.
                            </p>
                            @error('recipients')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr class="border-dashed my-4">

                        <!-- Content -->
                        <div class="mb-4">
                            <h6 class="text-uppercase small text-body-secondary mb-3">2. Message</h6>

                            <p class="small text-body-secondary mb-3">
                                Use <code>{name}</code> in the subject, heading, message, or button label to insert the
                                shipment recipient's name. Use <code>{email}</code> to insert their email address.
                            </p>

                            <label class="form-label text-uppercase small">Email language</label>
                            <div class="row g-2 mb-4">
                                <div class="col-md-4">
                                    <label class="border border-dashed rounded-4 p-3 d-block h-100">
                                        <span class="form-check d-flex align-items-start gap-2 mb-0">
                                            <input class="form-check-input mt-1" type="radio" value="recipient"
                                                wire:model.live="language_mode">
                                            <span>
                                                <span class="d-block fw-semibold">Each recipient's language</span>
                                                <span class="d-block small text-body-secondary">Recommended</span>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="border border-dashed rounded-4 p-3 d-block h-100">
                                        <span class="form-check d-flex align-items-start gap-2 mb-0">
                                            <input class="form-check-input mt-1" type="radio" value="de"
                                                wire:model.live="language_mode">
                                            <span>
                                                <span class="d-block fw-semibold">German only</span>
                                                <span class="d-block small text-body-secondary">Everyone receives German</span>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="border border-dashed rounded-4 p-3 d-block h-100">
                                        <span class="form-check d-flex align-items-start gap-2 mb-0">
                                            <input class="form-check-input mt-1" type="radio" value="en"
                                                wire:model.live="language_mode">
                                            <span>
                                                <span class="d-block fw-semibold">English only</span>
                                                <span class="d-block small text-body-secondary">Everyone receives English</span>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            @if ($language_mode === 'recipient')
                                <div class="alert alert-light border border-dashed rounded-4 mb-4">
                                    <i class="bx bx-info-circle me-1"></i>
                                    You are sending in each recipient's preferred language. Please provide both the
                                    German and English version so every customer receives a reviewed translation.
                                </div>
                            @endif

                            @if ($language_mode === 'recipient' || $language_mode === 'de')
                                <div class="border border-dashed rounded-4 p-3 p-md-4 mb-3">
                                    <h6 class="d-flex align-items-center mb-3">
                                        <span class="badge bg-primary me-2">DE</span>German content
                                    </h6>

                                    <div class="mb-3">
                                        <label class="form-label text-uppercase small" for="subject_de">Subject</label>
                                        <input type="text" id="subject_de"
                                            class="form-control rounded-4 border border-dashed @error('subject_de') is-invalid @enderror"
                                            wire:model="subject_de" maxlength="255">
                                        @error('subject_de')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label text-uppercase small" for="heading_de">Heading</label>
                                        <input type="text" id="heading_de"
                                            class="form-control rounded-4 border border-dashed @error('heading_de') is-invalid @enderror"
                                            wire:model="heading_de" maxlength="255">
                                        @error('heading_de')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label text-uppercase small" for="body_de">Message</label>
                                        <textarea id="body_de" rows="7"
                                            class="form-control rounded-4 border border-dashed @error('body_de') is-invalid @enderror"
                                            wire:model="body_de" maxlength="20000"
                                            placeholder="Write the German message. Line breaks become paragraphs."></textarea>
                                        @error('body_de')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="form-label text-uppercase small" for="action_text_de">Button
                                            label (optional)</label>
                                        <input type="text" id="action_text_de"
                                            class="form-control rounded-4 border border-dashed @error('action_text_de') is-invalid @enderror"
                                            wire:model="action_text_de" maxlength="100"
                                            placeholder="e.g. Sendung verfolgen">
                                        @error('action_text_de')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @endif

                            @if ($language_mode === 'recipient' || $language_mode === 'en')
                                <div class="border border-dashed rounded-4 p-3 p-md-4 mb-3">
                                    <h6 class="d-flex align-items-center mb-3">
                                        <span class="badge bg-dark me-2">EN</span>English content
                                    </h6>

                                    <div class="mb-3">
                                        <label class="form-label text-uppercase small" for="subject_en">Subject</label>
                                        <input type="text" id="subject_en"
                                            class="form-control rounded-4 border border-dashed @error('subject_en') is-invalid @enderror"
                                            wire:model="subject_en" maxlength="255">
                                        @error('subject_en')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label text-uppercase small" for="heading_en">Heading</label>
                                        <input type="text" id="heading_en"
                                            class="form-control rounded-4 border border-dashed @error('heading_en') is-invalid @enderror"
                                            wire:model="heading_en" maxlength="255">
                                        @error('heading_en')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label text-uppercase small" for="body_en">Message</label>
                                        <textarea id="body_en" rows="7"
                                            class="form-control rounded-4 border border-dashed @error('body_en') is-invalid @enderror"
                                            wire:model="body_en" maxlength="20000"
                                            placeholder="Write the English message. Line breaks become paragraphs."></textarea>
                                        @error('body_en')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="form-label text-uppercase small" for="action_text_en">Button
                                            label (optional)</label>
                                        <input type="text" id="action_text_en"
                                            class="form-control rounded-4 border border-dashed @error('action_text_en') is-invalid @enderror"
                                            wire:model="action_text_en" maxlength="100"
                                            placeholder="e.g. Track Your Shipment">
                                        @error('action_text_en')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @endif

                            <div class="mb-2">
                                <label class="form-label text-uppercase small" for="action_url">Button URL
                                    (optional)</label>
                                <input type="url" id="action_url"
                                    class="form-control rounded-4 border border-dashed @error('action_url') is-invalid @enderror"
                                    wire:model="action_url" maxlength="2048"
                                    placeholder="https://rapidcourier.live/track?tracking_code=...">
                                @error('action_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    Used with the button label above. The button only appears when both are filled.
                                </div>
                            </div>
                        </div>

                        <hr class="border-dashed my-4">

                        <!-- Actions -->
                        <div class="d-flex flex-column flex-md-row align-items-md-center gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <label class="form-label text-uppercase small mb-0" for="preview_locale">Preview</label>
                                <select id="preview_locale" class="form-select form-select-sm rounded-3 border border-dashed"
                                    wire:model="preview_locale" style="width: auto;">
                                    <option value="de">German</option>
                                    <option value="en">English</option>
                                </select>
                                <button type="button" class="btn btn-sm btn-light border rounded-3"
                                    wire:click="preview">
                                    <i class="bx bx-show me-1"></i>Preview
                                </button>
                            </div>

                            <div class="ms-md-auto d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-light border rounded-4"
                                    wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft">
                                    <i class="bx bx-save me-2"></i>Save draft
                                </button>
                                <button type="button" class="btn btn-primary rounded-4"
                                    wire:click="prepareSend" wire:loading.attr="disabled" wire:target="prepareSend">
                                    <i class="bx bx-send me-2"></i>Send now
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Preview --}}
        @if ($showPreview && $previewHtml)
            <div class="col-12">
                <div class="card rounded-4 shadow border border-dashed">
                    <div class="card-header bg-body d-flex align-items-center border-bottom">
                        <h6 class="mb-0">Email preview ({{ strtoupper($preview_locale) }})</h6>
                        <button type="button" class="btn btn-sm btn-light rounded-3 ms-auto" wire:click="closePreview">
                            <i class="bx bx-x"></i> Close preview
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <iframe title="Email preview" sandbox="allow-popups allow-popups-to-escape-sandbox"
                            srcdoc="{{ $previewHtml }}"
                            style="display:block; width:100%; height:720px; border:0;"></iframe>
                    </div>
                </div>
            </div>
        @endif

        {{-- Campaign history --}}
        <div class="col-12">
            <div class="card rounded-4 shadow border border-dashed">
                <div class="card-header bg-body border-bottom">
                    <h6 class="mb-0">Previous campaigns</h6>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="small text-body-secondary text-uppercase">
                                <th class="ps-4">Campaign</th>
                                <th>Language</th>
                                <th class="text-center">Recipients</th>
                                <th class="text-center">Delivered</th>
                                <th class="text-center">Failed</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th class="pe-4 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($campaigns as $campaign)
                                @php
                                    $statusClass = match ($campaign->status) {
                                        'completed' => 'success',
                                        'failed' => 'danger',
                                        'sending' => 'warning',
                                        'queued' => 'info',
                                        default => 'secondary',
                                    };
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="d-block fw-semibold text-truncate" style="max-width: 240px;"
                                            title="{{ $campaign->subject_de ?: $campaign->subject_en }}">
                                            {{ $campaign->subject_de ?: ($campaign->subject_en ?: 'Untitled campaign') }}
                                        </span>
                                        @if ($campaign->subject_de && $campaign->subject_en)
                                            <span class="d-block small text-body-secondary text-truncate"
                                                style="max-width: 240px;">
                                                {{ $campaign->subject_en }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="small text-body-secondary">
                                        {{ $campaign->language_mode === 'recipient' ? 'Per recipient' : strtoupper($campaign->language_mode) }}
                                    </td>
                                    <td class="text-center">{{ $campaign->recipient_count }}</td>
                                    <td class="text-center text-success fw-semibold">{{ $campaign->sent_recipients }}</td>
                                    <td class="text-center {{ $campaign->failed_recipients > 0 ? 'text-danger fw-semibold' : 'text-body-secondary' }}">
                                        {{ $campaign->failed_recipients }}
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $statusClass }}">{{ ucfirst($campaign->status) }}</span>
                                    </td>
                                    <td class="small text-body-secondary">
                                        {{ $campaign->created_at?->format('M j, Y H:i') }}
                                    </td>
                                    <td class="pe-4 text-end">
                                        @if ($campaign->status === 'draft')
                                            <button type="button" class="btn btn-sm btn-light border rounded-3"
                                                wire:click="editCampaign({{ $campaign->id }})">
                                                <i class="bx bx-edit"></i> Edit
                                            </button>
                                        @endif

                                        @if (($campaign->failed_recipients > 0 &&
                                                in_array($campaign->status, ['completed', 'failed'], true)) ||
                                                ($campaign->pending_recipients > 0 && $campaign->status === 'failed'))
                                            <button type="button" class="btn btn-sm btn-warning rounded-3"
                                                wire:click="retryCampaign({{ $campaign->id }})"
                                                wire:loading.attr="disabled">
                                                <i class="bx bx-refresh"></i>
                                                {{ $campaign->failed_recipients > 0 ? 'Retry failed' : 'Resume' }}
                                            </button>
                                        @endif

                                        @if ($campaign->status === 'completed' && $campaign->failed_recipients === 0)
                                            <span class="small text-success"><i class="bx bx-check-circle"></i> Done</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-body-secondary py-5">
                                        No campaigns yet. Create your first campaign above.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($campaigns->hasPages())
                    <div class="card-footer bg-body border-top py-3">
                        {{ $campaigns->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Send confirmation --}}
    @if ($confirmingSend)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.55);"
            aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title">Confirm campaign send</h5>
                        <button type="button" class="btn-close" wire:click="cancelSend"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            This campaign will be queued for
                            <strong>{{ $confirmRecipientCount }}</strong> recipient(s).
                        </p>
                        <p class="mb-2 small text-body-secondary">
                            Language:
                            @if ($language_mode === 'recipient')
                                each recipient's preferred language (your configured default is used when no
                                preference is saved).
                            @else
                                {{ $language_mode === 'de' ? 'German' : 'English' }} for every recipient.
                            @endif
                        </p>
                        <p class="small text-body-secondary mb-0">
                            Emails are sent individually in the background. No recipient can see another
                            customer's address.
                        </p>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border rounded-4" wire:click="cancelSend">
                            Cancel
                        </button>
                        <button type="button" class="btn btn-primary rounded-4" wire:click="confirmSend"
                            wire:loading.attr="disabled" wire:target="confirmSend">
                            <i class="bx bx-send me-2"></i>Confirm &amp; send
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
