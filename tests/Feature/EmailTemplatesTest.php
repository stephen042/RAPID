<?php

namespace Tests\Feature;

use App\Mail\ShipmentCreated;
use App\Mail\ShipmentStatusUpdated;
use App\Models\Shipment;
use App\Models\TravelHistory;
use Tests\TestCase;

class EmailTemplatesTest extends TestCase
{
    public function test_german_shipment_created_email_is_fully_localized_and_branded(): void
    {
        $html = (new ShipmentCreated($this->shipment(), 'de'))->render();

        $this->assertStringContainsString('Ihre Sendung wurde erfolgreich erstellt', $html);
        $this->assertStringContainsString('Sendung verfolgen', $html);
        $this->assertStringContainsString('Alle Rechte vorbehalten.', $html);
        $this->assertStringContainsString('AAVX-8717-1540-7146', $html);
        $this->assertStringContainsString(
            route('track', ['tracking_code' => 'AAVX-8717-1540-7146']),
            $html
        );
        $this->assertStringNotContainsString('Your shipment has been created', $html);
        $this->assertStringNotContainsString('All rights reserved.', $html);
    }

    public function test_english_shipment_created_email_is_fully_localized_and_branded(): void
    {
        $html = (new ShipmentCreated($this->shipment(), 'en'))->render();

        $this->assertStringContainsString('Your shipment has been created', $html);
        $this->assertStringContainsString('Track Your Shipment', $html);
        $this->assertStringContainsString('All rights reserved.', $html);
        $this->assertStringContainsString('AAVX-8717-1540-7146', $html);
        $this->assertStringContainsString(
            route('track', ['tracking_code' => 'AAVX-8717-1540-7146']),
            $html
        );
        $this->assertStringNotContainsString('Ihre Sendung wurde erfolgreich erstellt', $html);
        $this->assertStringNotContainsString('Alle Rechte vorbehalten.', $html);
    }

    public function test_status_email_translates_known_status_values(): void
    {
        $german = (new ShipmentStatusUpdated($this->shipment(), $this->travelHistory(), 'de'))->render();
        $english = (new ShipmentStatusUpdated($this->shipment(), $this->travelHistory(), 'en'))->render();

        $this->assertStringContainsString('Unterwegs', $german);
        $this->assertStringNotContainsString('In transit', $german);
        $this->assertStringContainsString('In transit', $english);
    }

    public function test_shared_layout_uses_an_absolute_https_logo_and_responsive_tables(): void
    {
        $html = (new ShipmentCreated($this->shipment(), 'de'))->render();

        $this->assertMatchesRegularExpression('#https://[^"]+/images/logo-icon\.png#', $html);
        $this->assertStringContainsString('width="600"', $html);
        $this->assertStringContainsString('max-width: 620px', $html);
        $this->assertStringContainsString('tracking_code=AAVX-8717-1540-7146', $html);
    }

    protected function shipment(): Shipment
    {
        return new Shipment([
            'tracking_id' => 'AAVX-8717-1540-7146',
            'recipient_name' => 'Max Mustermann',
            'recipient_email' => 'max@example.com',
            'destination' => 'Berlin, Deutschland',
            'shipment_date' => '2026-12-12 09:30:00',
            'due_date' => '2026-12-15 17:00:00',
            'package_weight' => 4.5,
            'reference_number' => 'REF-38598292',
            'package_qty' => 2,
        ]);
    }

    protected function travelHistory(): TravelHistory
    {
        return new TravelHistory([
            'status' => 'In Transit',
            'feedback' => 'Shipment has left the distribution centre.',
            'location' => 'Hamburg',
            'map_link' => '',
            'timestamp' => '2026-12-13 11:15:00',
        ]);
    }
}
