<?php

namespace App\Support;

/**
 * Build tel: and WhatsApp deep links for Palestinian mobile numbers.
 * Local 059 / 056 → international 9705… for wa.me.
 */
class StaffPhoneLinks
{
    /**
     * Digits-only phone for tel: href (keeps leading 0 when present).
     */
    public static function telHref(?string $phone): ?string
    {
        $digits = CustomerPhoneNormalizer::toDigits((string) $phone);
        if ($digits === '') {
            return null;
        }

        return 'tel:' . $digits;
    }

    /**
     * WhatsApp click-to-chat URL, normalizing 059/056 → 970…
     */
    public static function whatsappHref(?string $phone): ?string
    {
        $digits = CustomerPhoneNormalizer::toDigits((string) $phone);
        if ($digits === '') {
            return null;
        }

        $core = CustomerPhoneNormalizer::mobileCore($digits);
        if ($core !== null) {
            return 'https://wa.me/970' . $core;
        }

        // Fallback: strip a single leading 0 and use remaining digits.
        if (str_starts_with($digits, '0') && strlen($digits) > 1) {
            $digits = substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }
}
