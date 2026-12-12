<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\TravelHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracking_page_opens_and_starts_tracking_from_tracking_code(): void
    {
        [$shipment] = $this->shipmentWithHistory();

        $this->get(route('track', ['tracking_code' => $shipment->tracking_id]))
            ->assertOk()
            ->assertSee('AAVX-8717-1540-7146')
            ->assertSee('In Transit')
            ->assertSee('Hamburg')
            ->assertSee('13th December 2026')
            ->assertSee('google.com/maps/embed', false);
    }

    public function test_tracking_page_still_works_without_a_tracking_code(): void
    {
        $this->get(route('track'))
            ->assertOk()
            ->assertSee('Tracking ID');
    }

    public function test_tracking_page_works_for_a_new_shipment_without_history(): void
    {
        $shipment = Shipment::create([
            'tracking_id' => 'NEW-0000-0000-0001',
            'recipient_name' => 'Max Mustermann',
            'recipient_email' => 'max@example.com',
            'destination' => 'Berlin, Deutschland',
            'shipment_date' => '2026-12-12',
            'due_date' => '2026-12-15',
            'package_weight' => 4.5,
            'reference_number' => 'REF-10000001',
            'package_qty' => 1,
        ]);

        $this->get(route('track', ['tracking_code' => $shipment->tracking_id]))
            ->assertOk()
            ->assertSee('NEW-0000-0000-0001')
            ->assertSee('Processing');
    }

    public function test_legacy_tracker_links_with_tracking_id_still_work(): void
    {
        [$shipment] = $this->shipmentWithHistory();

        $this->get(route('tracker', ['tracking_id' => $shipment->tracking_id]))
            ->assertOk()
            ->assertSee('AAVX-8717-1540-7146')
            ->assertSee('In Transit');
    }

    /**
     * @return array{0: Shipment, 1: TravelHistory}
     */
    protected function shipmentWithHistory(): array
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

        $history = TravelHistory::create([
            'shipment_id' => $shipment->id,
            'status' => 'In Transit',
            'feedback' => 'Shipment has left the distribution centre.',
            'location' => 'Hamburg',
            'map_link' => '<iframe src="https://www.google.com/maps/embed?pb=example"></iframe>',
            'timestamp' => '2026-12-13 11:15:00',
        ]);

        return [$shipment, $history];
    }
}
