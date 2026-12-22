<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY', '6LerSwwoAAAAAGyuy76MjC7WTS8fGT0kd2obeKsO'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Twilio WhatsApp alerts (new inquiries / orders)
    |--------------------------------------------------------------------------
    |
    | Pure curl REST calls from TwilioWhatsAppService — no extra packages.
    | Sandbox works with Body text; production Meta templates use ContentSid.
    |
    */
    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
        'whatsapp_to' => env('TWILIO_WHATSAPP_TO'),
        'whatsapp_content_sid' => env('TWILIO_WHATSAPP_CONTENT_SID'),
        // null = auto (enabled when SID/Token/From/To are all set); false disables
        'whatsapp_enabled' => filter_var(
            env('TWILIO_WHATSAPP_ENABLED', null),
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        ),
    ],

];
