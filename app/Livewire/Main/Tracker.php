<?php

namespace App\Livewire\Main;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Models\Shipment;

class Tracker extends Component
{
    #[Layout('layouts.main')]
    #[Title('Advanced Shipment Tracking')]

    // Public properties
    public $shipment_information;
    public $map_link;

    // Mount the component and fetch shipment data
    public function mount()
    {
        // The public tracking page uses tracking_code. Accept tracking_id as a
        // legacy alias so previously shared links keep working.
        $tracking_code = request()->query('tracking_code') ?: request()->query('tracking_id');

        if ($tracking_code) {
            // Attempt to retrieve shipment data
            $this->shipment_information = $this->getShipmentData($tracking_code);

            // If no shipment data is found, flash a message and redirect
            if (!$this->shipment_information) {
                session()->flash('message', 'We were unable to find the shipment associated with the provided Tracking ID. Please verify the ID and try again. If the issue persists, kindly contact our support team for further assistance.');
                return redirect()->route('track');
            }
        }
    }

    /**
     * Fetch shipment data based on the tracking ID.
     *
     * @param $tracking_id
     * @return Shipment|null
     */
    private function getShipmentData($tracking_id)
    {
        // Fetch shipment data based on the tracking ID
        return Shipment::with([
            'travelHistories' => function ($query) {
                // Travel histories are stored with a timestamp column. The
                // view reverses the collection to show the newest update first.
                $query->orderBy('timestamp');
            }
        ])->where('tracking_id', $tracking_id)->first();
    }

    /**
     * Convert weight from kg to pounds.
     *
     * @param $kg
     * @return float
     */
    private function weightConverter($kg)
    {
        // Convert weight from kg to pounds
        return $kg * 2.20462;
    }


    /**
     * Validate if the map link is a valid Google Maps URL.
     *
     * @param $map_link
     * @return bool
     */
    // private function isValidMapLink($map_link)
    // {
    //     // Validate if the map link is a valid Google Maps URL
    //     return filter_var($map_link, FILTER_VALIDATE_URL); //&& str_contains($map_link, 'google.com/maps');
    // }

    private function isValidMapLink($htmlString)
    {
        // Check if string contains <iframe and a src pointing to a google maps domain
        $isIframe = stripos($htmlString, '<iframe') !== false;
        $isGoogleMap = preg_match('/src="https?:\/\/(www\.)?(google\.com\/maps|maps\.google\.com)/i', $htmlString);

        return $isIframe && $isGoogleMap;
    }


    public function render()
    {
        // Add weight in pounds to shipment information if available
        if ($this->shipment_information?->package_weight) {
            $this->shipment_information->weight_in_pounds = $this->weightConverter($this->shipment_information->package_weight);
        }

        // Add map link to shipment information
        $lastHistory = $this->shipment_information?->travelHistories->last();
        $this->map_link = $lastHistory?->map_link;
        $this->map_link = $this->isValidMapLink($this->map_link) ? $this->map_link : null;

        // Render the view with the shipment information
        return view('livewire.main.tracker');
    }
}
