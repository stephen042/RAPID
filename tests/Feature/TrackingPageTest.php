<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\TravelHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracking_page_opens_from_a_tracking_link(): void
    {
        $shipment = Shipment::create([
            'tracking_id' => 'AAVX-8717-1540-7146',
            'recipient_name' => 'Max Mustermann',
            'recipient_email' => 'max@example.com',
            'destination' => 'Berlin, Deutschland',
            'shipment_date' => '2026-12-12',
            'due_date' => '2026-12-15',
            'package_weight' => 4.5,
            'reference_number' => 'REF-38598292',
            'package_qty' => 2,
        ]);

        TravelHistory::create([
            'shipment_id' => $shipment->id,
            'status' => 'In Transit',
            'feedback' => 'Shipment has left the distribution centre.',
            'location' => 'Hamburg',
            'map_link' => '',
            'timestamp' => '2026-12-13 11:15:00',
        ]);

        $this->get(route('tracker', ['tracking_id' => $shipment->tracking_id]))
            ->assertOk()
            ->assertSee('AAVX-8717-1540-7146')
            ->assertSee('In Transit')
            ->assertSee('Hamburg')
            ->assertSee('13th December 2026');
    }
}
