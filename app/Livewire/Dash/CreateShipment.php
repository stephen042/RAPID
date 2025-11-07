<?php

namespace App\Livewire\Dash;

use Livewire\Component;
use App\Models\Shipment;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\Mail;
use App\Mail\Appmail;


class CreateShipment extends Component
{
    #[Layout('layouts.dash')]
    #[Title('Create Shipment')]

    public $recipient_name;
    public $recipient_email;
    public $destination;
    public $shipment_date;
    public $due_date;
    public $package_weight;
    public $package_qty;

    // Method to generate tracking ID in the format AAVX-8717-1540-7146
    private function generateTrackingId()
    {
        // Generates 4 random uppercase letters (no numbers)
        $letters = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4));

        // Generates 3 random numbers between 1000 and 9999 for the numeric sections
        $numbers1 = mt_rand(1000, 9999);
        $numbers2 = mt_rand(1000, 9999);
        $numbers3 = mt_rand(1000, 9999);

        // Returns the generated tracking ID in the correct format using interpolation
        return "{$letters}-{$numbers1}-{$numbers2}-{$numbers3}";
    }

    // Method to generate reference number in the format REF-38598292
    private function generateReferenceNumber()
    {
        // Generates a random 8-digit number
        return 'REF-' . rand(10000000, 99999999);
    }

    // Method to save shipment data
    public function createShipment()
    {
        $shipment = Shipment::create([
            'tracking_id' => $this->generateTrackingId(),
            'recipient_name' => $this->recipient_name,
            'recipient_email' => $this->recipient_email,
            'destination' => $this->destination,
            'shipment_date' => Carbon::parse($this->shipment_date)->format('Y-m-d H:i:s'),
            'due_date' => Carbon::parse($this->due_date)->format('Y-m-d H:i:s'),
            'package_weight' => $this->package_weight,
            'reference_number' => $this->generateReferenceNumber(),
            'package_qty' => $this->package_qty,
        ]);

        // ✅ Prepare email content
        $title = "Your Shipment Has Been Created";
        $subject = "Shipment Confirmation – Tracking ID: {$shipment->tracking_id}";

        // Format the dates
        $formattedShipmentDate = Carbon::parse($shipment->shipment_date)->format('F j, Y • g:i A');
        $formattedDueDate = Carbon::parse($shipment->due_date)->format('F j, Y • g:i A');

        $body = "
            Hello {$shipment->recipient_name},

            We’re pleased to inform you that your shipment has been successfully created. Below are the details of your order:

            ---------------------------------------
            🔹 Tracking ID: {$shipment->tracking_id}

            🔹 Reference Number: {$shipment->reference_number}

            🔹 Destination: {$shipment->destination}

            🔹 Shipment Date: {$formattedShipmentDate}

            🔹 Due Date: {$formattedDueDate}

            🔹 Package Weight: {$shipment->package_weight} kg

            🔹 Package Quantity: {$shipment->package_qty}
            ---------------------------------------

            You can track your shipment anytime using your Tracking ID.
            We will continue to send you email updates as your shipment progresses through each stage.

            Thank you for choosing our courier service.
            Safe delivery is our priority.
        ";


        // ✅ Send the email
        Mail::to($shipment->recipient_email)->send(new Appmail(
            title: $title,
            body: $body,
            subject: $subject
        ));

        session()->flash('message', 'Shipment created successfully and email sent!');
        $this->reset();
    }

    public function render()
    {
        return view('livewire.dash.create-shipment');
    }
}
