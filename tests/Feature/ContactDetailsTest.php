<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContactDetailsTest extends TestCase
{
    public function test_login_page_renders_when_optional_contact_details_are_missing(): void
    {
        config([
            'mail.brand.support_phone' => null,
            'mail.brand.support_email' => null,
        ]);

        $this->get(route('login'))->assertOk();
    }

    public function test_contact_page_renders_when_optional_contact_details_are_missing(): void
    {
        config([
            'mail.brand.support_phone' => null,
            'mail.brand.support_email' => null,
        ]);

        $this->get(route('contact'))->assertOk();
    }
}
