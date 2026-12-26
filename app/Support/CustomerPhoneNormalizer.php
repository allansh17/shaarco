<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Support\Collection;

/**
 * Normalize and match Palestinian / Israeli mobile numbers for customer login.
 *
 * Accepts common local and international variants (059…, +970…, +972…, 00…, etc.)
 * and compares against stored values that may include spaces, dashes, or a leading +.
 */
class CustomerPhoneNormalizer
{
    /**
     * Strip spaces, hyphens, parentheses, dots, +, and a leading 00; keep digits only.
     */
    public static function toDigits(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/[\s\-\(\)\.\+]/u', '', $value) ?? '';

        if (str_starts_with($value, '00')) {
            $value = substr($value, 2);
        }

        return preg_replace('/\D+/', '', $value) ?? '';
    }

    /**
     * Reduce a digit string to the 9-digit national mobile core (5XXXXXXXX), or null.
     */
    public static function mobileCore(string $digits): ?string
    {
        if ($digits === '') {
            return null;
        }

        if (preg_match('/^(?:970|972)(5\d{8})$/', $digits, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^0(5\d{8})$/', $digits, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^(5\d{8})$/', $digits, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Whether two phone strings refer to the same regional mobile number.
     */
    public static function phonesMatch(string $left, string $right): bool
    {
        $coreLeft = self::mobileCore(self::toDigits($left));
        $coreRight = self::mobileCore(self::toDigits($right));

        return $coreLeft !== null
            && $coreRight !== null
            && hash_equals($coreLeft, $coreRight);
    }

    /**
     * Common exact-string variants used when querying or asserting matches.
     *
     * @return list<string>
     */
    public static function loginVariants(string $input): array
    {
        $core = self::mobileCore(self::toDigits($input));

        if ($core === null) {
            return [];
        }

        $local = '0' . $core;

        return array_values(array_unique([
            $local,
            $core,
            '970' . $core,
            '972' . $core,
            '+970' . $core,
            '+972' . $core,
            '00970' . $core,
            '00972' . $core,
        ]));
    }

    /**
     * SQL expression that strips common phone formatting from a column (MySQL + SQLite).
     */
    public static function sqlDigitsExpression(string $column = 'phone'): string
    {
        // Nested REPLACE keeps the query portable without REGEXP_REPLACE.
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '+', ''), '/', '')";
    }

    /**
     * Find customers whose stored phone matches the login input flexibly.
     *
     * @return Collection<int, Customer>
     */
    public static function findCustomersByPhone(string $input): Collection
    {
        $core = self::mobileCore(self::toDigits($input));

        if ($core === null) {
            return collect();
        }

        $local = '0' . $core;
        $digitsSql = self::sqlDigitsExpression('phone');

        return Customer::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->where(function ($query) use ($digitsSql, $core, $local) {
                $query->whereRaw("{$digitsSql} LIKE ?", ['%' . $core])
                    ->orWhereRaw("{$digitsSql} LIKE ?", ['%' . $local])
                    // Also catch values that still start with 00 after stripping +
                    ->orWhereRaw("{$digitsSql} LIKE ?", ['%00' . '970' . $core])
                    ->orWhereRaw("{$digitsSql} LIKE ?", ['%00' . '972' . $core]);
            })
            ->get()
            ->filter(function (Customer $customer) use ($input) {
                return self::phonesMatch($input, (string) $customer->phone);
            })
            ->values();
    }
}
