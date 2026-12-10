<?php

/**
 * MS7: platform support desk configuration.
 *
 * The SLA hours are overridable from Platform Settings > Support. Canned
 * responses are quick-fill templates for operators and can be extended without
 * a database migration.
 */
return [

    'sla' => [
        'first_response_hours' => (int) env('PLATFORM_SUPPORT_FIRST_RESPONSE_HOURS', 8),
        'resolution_hours' => (int) env('PLATFORM_SUPPORT_RESOLUTION_HOURS', 72),
    ],

    'canned_responses' => [
        [
            'label' => 'Request a screenshot',
            'body' => "Thanks for reporting this. Could you share a screenshot of the screen where the error appears, along with the browser you are using? That will help us reproduce it quickly.",
        ],
        [
            'label' => 'Confirm billing details',
            'body' => "I have checked the billing records for your workspace. Please confirm the invoice number and the plan you expected so we can correct anything that is out of date.",
        ],
        [
            'label' => 'Feature request logged',
            'body' => "Thank you for the suggestion. I have logged this as a feature request for the product team. We will update you here when there is a change.",
        ],
        [
            'label' => 'Issue resolved',
            'body' => "This should be resolved now. Please refresh the page and let us know if you still see the same behaviour. I am keeping the ticket open for a day in case anything else comes up.",
        ],
    ],

];
