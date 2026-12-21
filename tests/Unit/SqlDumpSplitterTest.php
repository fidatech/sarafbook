<?php

namespace Tests\Unit;

use App\Services\LegacyImport\SqlDumpLoader;
use PHPUnit\Framework\TestCase;

class SqlDumpSplitterTest extends TestCase
{
    private function split(string $sql): array
    {
        $fh = fopen('php://memory', 'r+');
        fwrite($fh, $sql);
        rewind($fh);

        return iterator_to_array((new SqlDumpLoader)->statements($fh), false);
    }

    public function test_splits_a_phpmyadmin_dump(): void
    {
        $sql = <<<'SQL'
-- phpMyAdmin SQL Dump
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
/*!40101 SET NAMES utf8mb4 */;
/* a plain comment; with a semicolon */
INSERT INTO `entries` (`id`, `description`) VALUES
(1, 'semicolon; inside'),
(2, 'escaped \' quote and -- dashes'),
(3, 'doubled '' quote'),
(4, 'multi\nline; text');
# hash comment
CREATE TABLE `x` (`a` int);
SQL;
        $s = $this->split($sql);

        $this->assertCount(4, $s);
        $this->assertSame('SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO"', $s[0]);
        $this->assertSame('/*!40101 SET NAMES utf8mb4 */', $s[1]);
        $this->assertStringContainsString("'semicolon; inside'", $s[2]);
        $this->assertStringContainsString("'escaped \\' quote and -- dashes'", $s[2]);
        $this->assertStringContainsString("'multi\\nline; text'", $s[2]);
        $this->assertSame('CREATE TABLE `x` (`a` int)', $s[3]);
    }
}
