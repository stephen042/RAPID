<?php

namespace Tests\Feature;

use App\Livewire\Dash\CreateShipment;
use App\Livewire\Dash\ManageShipment;
use App\Mail\ShipmentCreated;
use App\Mail\ShipmentStatusUpdated;
use App\Models\Shipment;
use App\Models\TravelHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ShipmentEmailFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_shipment_sends_an_email_with_the_tracking_link_after_saving(): void
    {
        Mail::fake();

        $manager = $this->manager();

        Livewire::actingAs($manager)
            ->test(CreateShipment::class)
            ->set('recipient_name', 'Max Mustermann')
            ->set('recipient_email', 'max@example.com')
            ->set('destination', 'Berlin, Deutschland')
            ->set('shipment_date', '2026-12-12 09:30:00')
            ->set('due_date', '2026-12-15 17:00:00')
            ->set('package_weight', '4.5')
            ->set('package_qty', '2')
            ->call('createShipment')
            ->assertHasNoErrors();

        $shipment = Shipment::firstOrFail();

        $this->assertNotNull($shipment->tracking_id);

        Mail::assertSent(ShipmentCreated::class, function (ShipmentCreated $mail) use ($shipment) {
            return $mail->shipment->is($shipment)
                && $mail->hasTo('max@example.com')
                && str_contains($mail->render(), $shipment->tracking_id)
                && str_contains($mail->render(), route('track', ['tracking_code' => $shipment->tracking_id]));
        });
    }

    public function test_adding_shipment_history_sends_an_email_with_the_tracking_link_after_saving(): void
    {
        Mail::fake();

        $manager = $this->manager();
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

        Livewire::withQueryParams(['tracking_id' => $shipment->tracking_id])
            ->actingAs($manager)
            ->test(ManageShipment::class)
            ->set('travel_history_status', 'In Transit')
            ->set('travel_history_feedback', 'Departed the distribution centre.')
            ->set('travel_history_location', 'Hamburg')
            ->set('travel_history_map_link', 'https://maps.example.com/hamburg')
            ->set('travel_history_timestamp', '2026-12-13 11:15:00')
            ->call('saveTravelHistory')
            ->assertHasNoErrors();

        $history = TravelHistory::firstOrFail();

        $this->assertDatabaseHas('travel_histories', [
            'id' => $history->id,
            'shipment_id' => $shipment->id,
            'status' => 'In Transit',
        ]);

        Mail::assertSent(ShipmentStatusUpdated::class, function (ShipmentStatusUpdated $mail) use ($shipment, $history) {
            return $mail->shipment->is($shipment)
                && $mail->travelHistory->is($history)
                && $mail->hasTo('max@example.com')
                && str_contains($mail->render(), $shipment->tracking_id)
                && str_contains($mail->render(), route('track', ['tracking_code' => $shipment->tracking_id]));
        });
    }

    protected function manager(): User
    {
        return User::create([
            'email_address' => 'manager@example.com',
            'password' => 'secret-password',
            'account_role' => 'MANAGER',
            'account_status' => 'ACTIVE',
        ]);
    }
}
