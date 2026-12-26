<?php

namespace Tests\Unit;

use App\Support\CustomerPhoneNormalizer;
use PHPUnit\Framework\TestCase;

class CustomerPhoneNormalizerTest extends TestCase
{
    public function test_to_digits_strips_formatting_and_plus_and_00_prefix()
    {
        $this->assertSame('970591234567', CustomerPhoneNormalizer::toDigits('+970 59-123-4567'));
        $this->assertSame('972591234567', CustomerPhoneNormalizer::toDigits('00 972 (59) 123.4567'));
        $this->assertSame('0591234567', CustomerPhoneNormalizer::toDigits(' 059-123-4567 '));
    }

    public function test_mobile_core_accepts_palestinian_and_israeli_variants()
    {
        $expected = '591234567';

        $this->assertSame($expected, CustomerPhoneNormalizer::mobileCore('0591234567'));
        $this->assertSame($expected, CustomerPhoneNormalizer::mobileCore('591234567'));
        $this->assertSame($expected, CustomerPhoneNormalizer::mobileCore('970591234567'));
        $this->assertSame($expected, CustomerPhoneNormalizer::mobileCore('972591234567'));
    }

    public function test_phones_match_across_local_international_and_messy_stored_formats()
    {
        $inputs = [
            '0591234567',
            '+970591234567',
            '970591234567',
            '+972591234567',
            '972591234567',
            '591234567',
            '059-123-4567',
            '+970 59 123 4567',
        ];

        $storedFormats = [
            '0591234567',
            '059-123-4567',
            '+970591234567',
            '972 591 234 567',
            '(059) 123-4567',
        ];

        foreach ($inputs as $input) {
            foreach ($storedFormats as $stored) {
                $this->assertTrue(
                    CustomerPhoneNormalizer::phonesMatch($input, $stored),
                    "Expected match for input [{$input}] vs stored [{$stored}]"
                );
            }
        }
    }

    public function test_phones_do_not_match_different_numbers()
    {
        $this->assertFalse(CustomerPhoneNormalizer::phonesMatch('0591234567', '0591234568'));
        $this->assertFalse(CustomerPhoneNormalizer::phonesMatch('0501234567', '0591234567'));
    }

    public function test_login_variants_include_common_regional_forms()
    {
        $variants = CustomerPhoneNormalizer::loginVariants('059-123-4567');

        $this->assertContains('0591234567', $variants);
        $this->assertContains('591234567', $variants);
        $this->assertContains('+970591234567', $variants);
        $this->assertContains('+972591234567', $variants);
        $this->assertContains('970591234567', $variants);
        $this->assertContains('972591234567', $variants);
    }

    /**
     * @dataProvider otherPrefixProvider
     */
    public function test_other_israeli_palestinian_prefixes_normalize(string $local)
    {
        $core = substr($local, 1);

        $this->assertSame($core, CustomerPhoneNormalizer::mobileCore(CustomerPhoneNormalizer::toDigits($local)));
        $this->assertTrue(CustomerPhoneNormalizer::phonesMatch($local, '+970' . $core));
        $this->assertTrue(CustomerPhoneNormalizer::phonesMatch($local, '+972' . $core));
        $this->assertTrue(CustomerPhoneNormalizer::phonesMatch($local, '00' . '970' . $core));
    }

    public function otherPrefixProvider(): array
    {
        return [
            ['0501234567'],
            ['0521234567'],
            ['0531234567'],
            ['0541234567'],
            ['0551234567'],
            ['0561234567'],
            ['0581234567'],
            ['0591234567'],
        ];
    }
}
