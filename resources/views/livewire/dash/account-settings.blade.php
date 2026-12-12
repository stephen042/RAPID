<div class="col-lg-8 col-xl-9">
    <!-- Title -->
    <div class="d-flex align-items-center mb-3">
        <h1 class="h5 d-flex align-items-center mb-0 fw-light">
            <i class="bx bx-globe me-2"></i>Language Preference
        </h1>

        <!-- Responsive sidebar toggler -->
        <button class="btn btn-primary btn-sm d-lg-none rounded-3 flex-shrink-0 ms-auto" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar" aria-controls="offcanvasSidebar">
            <i class="fas fa-sliders-h"></i> Menu
        </button>
    </div>

    <div class="row g-3">
        @if (session()->has('message'))
            <div class="col-lg-12">
                <div class="alert alert-secondary border border-secondary border-dashed mb-2 rounded-4 alert-dismissible fade show"
                    role="alert">
                    <strong>Feedback!</strong> {{ session('message') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        <div class="col-lg-12">
            <div class="card rounded-4 shadow border border-dashed">
                <div class="card-body p-4 p-md-5">
                    <h5 class="mb-2">Email language</h5>
                    <p class="text-body-secondary mb-4">
                        Select the language you would like to receive automatic shipment and account emails in.
                        If you choose the company default, the language configured by the administrator is used.
                    </p>

                    <form wire:submit.prevent="save">
                        <div class="mb-3">
                            <label for="email_language" class="form-label text-uppercase small">
                                Preferred language
                            </label>
                            <select id="email_language"
                                class="form-select rounded-4 border border-dashed @error('email_language') is-invalid @enderror"
                                wire:model="email_language">
                                <option value="">
                                    Use company default ({{ $default_language === 'de' ? 'German (Deutsch)' : 'English' }})
                                </option>
                                @foreach ($options as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('email_language')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary rounded-4 mt-3 d-inline-flex align-items-center"
                            wire:loading.attr="disabled" wire:target="save">
                            <i class="bx bx-save me-2"></i>Save preference
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
