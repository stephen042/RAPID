<?php

return [

    'date_format' => [
        'datetime' => 'd.m.Y, H:i',
    ],

    'common' => [
        'track_shipment' => 'Sendung verfolgen',
        'questions' => 'Bei Fragen antworten Sie einfach auf diese E-Mail oder kontaktieren Sie unser Support-Team.',
        'support' => 'Support kontaktieren',
        'regards' => 'Mit freundlichen Grüßen',
        'team' => 'Ihr :company Team',
    ],

    'campaigns' => [
        'untitled' => 'Unbenannte Kampagne',
        'customer' => 'Kunde',
    ],

    'footer' => [
        'tagline' => 'Ihr zuverlässiger Partner für schnelle und sichere Lieferungen.',
        'questions' => 'Fragen? Unser Support-Team hilft Ihnen gerne weiter.',
        'website' => 'Website',
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'rights' => 'Alle Rechte vorbehalten.',
    ],

    'shipment_created' => [
        'subject' => 'Ihre Sendung wurde erstellt – Tracking-ID: :tracking_id',
        'preheader' => 'Ihre Sendung :tracking_id wurde erfolgreich erstellt.',
        'title' => 'Ihre Sendung wurde erfolgreich erstellt',
        'greeting' => 'Guten Tag :name,',
        'intro' => 'vielen Dank für Ihr Vertrauen. Ihre Sendung wurde erfolgreich angelegt. Nachfolgend finden Sie die wichtigsten Details zu Ihrer Bestellung:',
        'tracking_id' => 'Tracking-ID',
        'reference' => 'Referenznummer',
        'destination' => 'Zielort',
        'shipment_date' => 'Versanddatum',
        'due_date' => 'Voraussichtliche Zustellung',
        'package_weight' => 'Paketgewicht',
        'package_quantity' => 'Paketanzahl',
        'outro' => 'Sie können den Status Ihrer Sendung jederzeit über Ihre Tracking-ID verfolgen. Wir informieren Sie weiterhin automatisch über jeden Fortschritt Ihrer Sendung.',
        'closing' => 'Vielen Dank für Ihr Vertrauen. Die sichere Zustellung hat für uns höchste Priorität.',
    ],

    'shipment_status' => [
        'subject' => 'Statusaktualisierung zu Ihrer Sendung – :tracking_id',
        'preheader' => 'Es gibt eine neue Statusmeldung zu Ihrer Sendung :tracking_id.',
        'title' => 'Aktualisierung zum Sendungsstatus',
        'greeting' => 'Guten Tag :name,',
        'intro' => 'es gibt eine neue Statusmeldung zu Ihrer Sendung:',
        'status' => 'Aktueller Status',
        'feedback' => 'Hinweis',
        'location' => 'Standort',
        'updated_at' => 'Aktualisiert am',
        'outro' => 'Den aktuellen Status und den vollständigen Sendungsverlauf können Sie jederzeit mit Ihrer Tracking-ID abrufen.',
        'closing' => 'Vielen Dank, dass Sie unsere Dienste nutzen.',
        'statuses' => [
            'Picked up' => 'Abgeholt',
            'In Transit' => 'Unterwegs',
            'Delayed' => 'Verzögert',
            'Delivered' => 'Zugestellt',
            'Held' => 'Zurückgehalten',
            'Custom verification' => 'Zollprüfung',
            'GST (Goods and Services Tax)' => 'GST (Waren- und Dienstleistungssteuer)',
            'Import Processing Charge (IPC)' => 'Importbearbeitungsgebühr (IPC)',
            'Duty and Tax Assessment' => 'Zoll- und Steuerfestsetzung',
            'Biosecurity' => 'Biosicherheit',
            'Port/Handling Charges' => 'Hafen- und Abfertigungsgebühren',
        ],
    ],

];
