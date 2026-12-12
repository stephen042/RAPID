<div class="col-lg-8 col-xl-9">
    <!-- Title -->
    <div class="d-flex align-items-center mb-3">
        <h1 class="h5 d-flex align-items-center mb-0 fw-light">
            <i class="bx bx-envelope me-2"></i>Email Settings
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
                    <h5 class="mb-2">Default email language</h5>
                    <p class="text-body-secondary mb-4">
                        Choose the language used for automatic emails when a customer has not selected a personal
                        preference. Customer preferences always take priority over this setting.
                    </p>

                    <form wire:submit.prevent="save">
                        <div class="mb-3">
                            <label for="email_language" class="form-label text-uppercase small">
                                Default language <span class="text-danger">*</span>
                            </label>
                            <select id="email_language"
                                class="form-select rounded-4 border border-dashed @error('email_language') is-invalid @enderror"
                                wire:model="email_language">
                                @foreach ($options as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('email_language')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="alert alert-light border border-dashed rounded-4 mt-4 mb-0">
                            <strong class="d-block mb-1">Language priority</strong>
                            <span class="small text-body-secondary">
                                1. Customer's saved email language<br>
                                2. Admin default configured here<br>
                                3. German as the final fallback
                            </span>
                        </div>

                        <button type="submit" class="btn btn-primary rounded-4 mt-4 d-inline-flex align-items-center"
                            wire:loading.attr="disabled" wire:target="save">
                            <i class="bx bx-save me-2"></i>Save settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
