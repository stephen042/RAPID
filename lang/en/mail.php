<?php

return [

    'date_format' => [
        'datetime' => 'M j, Y, g:i A',
    ],

    'common' => [
        'track_shipment' => 'Track Your Shipment',
        'questions' => 'If you have any questions, simply reply to this email or contact our support team.',
        'support' => 'Contact support',
        'regards' => 'Kind regards',
        'team' => ':company Team',
    ],

    'campaigns' => [
        'untitled' => 'Untitled campaign',
        'customer' => 'Customer',
    ],

    'footer' => [
        'tagline' => 'Your trusted partner for fast and secure deliveries.',
        'questions' => 'Questions? Our support team is happy to help.',
        'website' => 'Website',
        'email' => 'Email',
        'phone' => 'Phone',
        'rights' => 'All rights reserved.',
    ],

    'shipment_created' => [
        'subject' => 'Your shipment has been created – Tracking ID: :tracking_id',
        'preheader' => 'Your shipment :tracking_id has been created successfully.',
        'title' => 'Your shipment has been created',
        'greeting' => 'Hello :name,',
        'intro' => 'Thank you for your trust. Your shipment has been created successfully. Please find the most important details below:',
        'tracking_id' => 'Tracking ID',
        'reference' => 'Reference number',
        'destination' => 'Destination',
        'shipment_date' => 'Shipment date',
        'due_date' => 'Estimated delivery',
        'package_weight' => 'Package weight',
        'package_quantity' => 'Package quantity',
        'outro' => 'You can track the status of your shipment at any time using your Tracking ID. We will continue to keep you informed automatically as your shipment progresses.',
        'closing' => 'Thank you for choosing our service. Safe delivery is our highest priority.',
    ],

    'shipment_status' => [
        'subject' => 'Shipment status update – :tracking_id',
        'preheader' => 'There is a new status update for your shipment :tracking_id.',
        'title' => 'Shipment status update',
        'greeting' => 'Hello :name,',
        'intro' => 'There is a new update regarding your shipment:',
        'status' => 'Current status',
        'feedback' => 'Update',
        'location' => 'Location',
        'updated_at' => 'Updated at',
        'outro' => 'You can view the current status and full shipment history at any time using your Tracking ID.',
        'closing' => 'Thank you for using our service.',
        'statuses' => [
            'Picked up' => 'Picked up',
            'In Transit' => 'In transit',
            'Delayed' => 'Delayed',
            'Delivered' => 'Delivered',
            'Held' => 'Held',
            'Custom verification' => 'Customs verification',
            'GST (Goods and Services Tax)' => 'GST (Goods and Services Tax)',
            'Import Processing Charge (IPC)' => 'Import Processing Charge (IPC)',
            'Duty and Tax Assessment' => 'Duty and tax assessment',
            'Biosecurity' => 'Biosecurity',
            'Port/Handling Charges' => 'Port/handling charges',
        ],
    ],

];
