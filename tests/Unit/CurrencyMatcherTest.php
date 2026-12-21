<?php

namespace Tests\Unit;

use App\Services\LegacyImport\CurrencyMatcher;
use PHPUnit\Framework\TestCase;

class CurrencyMatcherTest extends TestCase
{
    public function test_matches_currencies_seen_in_client_databases(): void
    {
        $this->assertSame('AFN', CurrencyMatcher::match('افغانی', '؋'));
        $this->assertSame('AFN', CurrencyMatcher::match('افغانی', 'AFN'));
        $this->assertSame('USD', CurrencyMatcher::match('ډالر', '$'));
        $this->assertSame('PKR', CurrencyMatcher::match('کلداری', '₨'));
        $this->assertSame('EUR', CurrencyMatcher::match('ایرو', '€'));
        $this->assertSame('AED', CurrencyMatcher::match('درهم', 'AED'));
        $this->assertSame('SAR', CurrencyMatcher::match('ریال', 'SAR'));
        $this->assertSame('GBP', CurrencyMatcher::match('پونډ', '£'));
        $this->assertSame('GBP', CurrencyMatcher::match('پوند', 'GBP'));
        $this->assertSame('KWD', CurrencyMatcher::match('دینار', 'KWD'));
        $this->assertNull(CurrencyMatcher::match('something', 'X'));
    }

    public function test_rate_plausibility(): void
    {
        $this->assertTrue(CurrencyMatcher::plausible('AFN', 69.4));
        $this->assertTrue(CurrencyMatcher::plausible('EUR', 0.917));
        $this->assertFalse(CurrencyMatcher::plausible('EUR', 114.4)); // Sahargul: an AFN rate
        $this->assertFalse(CurrencyMatcher::plausible('GBP', 0));
        $this->assertFalse(CurrencyMatcher::plausible('SAR', 0));      // Jalalabad
    }
}
