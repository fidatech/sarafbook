<?php

namespace Tests\Unit;

use App\Services\LegacyImport\LegacyAmount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LegacyAmountTest extends TestCase
{
    /** Old amounts are read the way MySQL's CAST(... AS DECIMAL(20,4)) read them in the old system. */
    #[DataProvider('amounts')]
    public function test_reads_amounts_like_mysql(?string $stored, string $expected): void
    {
        $this->assertSame($expected, LegacyAmount::parse($stored));
    }

    public static function amounts(): array
    {
        return [
            'null' => [null, '0.0000'],
            'empty' => ['', '0.0000'],
            'plain' => ['12000', '12000.0000'],
            'trailing junk' => ['2000`', '2000.0000'],
            'trailing question mark' => ['645900?', '645900.0000'],
            'leading junk is zero' => ['?6010', '0.0000'],
            'zero width joiner' => ["33600\u{200D}", '33600.0000'],
            'decimals round half up' => ['12.55555', '12.5556'],
            'decimals round down' => ['12.55554', '12.5555'],
            'negative' => ['-5', '-5.0000'],
            'thousands comma stops' => ['1,000', '1.0000'],
            'spaces' => [' 300 ', '300.0000'],
        ];
    }

    public function test_clean_detection(): void
    {
        $this->assertTrue(LegacyAmount::isClean(null));
        $this->assertTrue(LegacyAmount::isClean(''));
        $this->assertTrue(LegacyAmount::isClean('10.5'));
        $this->assertFalse(LegacyAmount::isClean('2000`'));
        $this->assertFalse(LegacyAmount::isClean("400\u{200D}"));
    }
}
