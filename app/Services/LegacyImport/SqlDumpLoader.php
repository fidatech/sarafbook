<?php

namespace App\Services\LegacyImport;

use App\Tenancy\Databases;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Loads a phpMyAdmin / mysqldump .sql file into the staging database, statement by statement,
 * without needing the mysql command-line client (not available on shared hosting).
 */
class SqlDumpLoader
{
    public function __construct(private string $connection = 'legacy') {}

    public function connection(): Connection
    {
        return DB::connection($this->connection);
    }

    /** Create the staging database if the server allows it, then drop every table in it. */
    public function prepare(): void
    {
        $config = config("database.connections.{$this->connection}");
        $name = $config['database'];

        try {
            $this->connection()->getPdo();
        } catch (\Throwable $e) {
            // The database may not exist yet: create it (through cPanel on cPanel hosting).
            DB::purge($this->connection);
            app(Databases::class)->create($name);
            DB::purge($this->connection);
        }

        $db = $this->connection();
        $db->statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($db->select('SHOW FULL TABLES WHERE Table_type = ?', ['BASE TABLE']) as $row) {
            $table = array_values((array) $row)[0];
            $db->statement("DROP TABLE IF EXISTS `$table`");
        }
        foreach ($db->select('SHOW FULL TABLES WHERE Table_type = ?', ['VIEW']) as $row) {
            $view = array_values((array) $row)[0];
            $db->statement("DROP VIEW IF EXISTS `$view`");
        }
        $db->statement('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * @param  callable(int $bytesRead, int $totalBytes):void|null  $progress
     * @return int number of statements executed
     */
    public function load(string $path, ?callable $progress = null): int
    {
        if (! is_readable($path)) {
            throw new RuntimeException("Cannot read SQL file: $path");
        }

        $pdo = $this->connection()->getPdo();
        $pdo->exec('SET NAMES utf8mb4');
        $total = filesize($path) ?: 0;
        $fh = fopen($path, 'rb');
        $count = 0;
        $read = 0;

        foreach ($this->statements($fh, $read) as $sql) {
            try {
                $pdo->exec($sql);
            } catch (\PDOException $e) {
                throw new RuntimeException('SQL file could not be loaded: '.$e->getMessage().' — near: '.mb_substr($sql, 0, 200));
            }
            $count++;
            if ($progress && $count % 50 === 0) {
                $progress($read, $total);
            }
        }
        fclose($fh);
        $progress && $progress($total, $total);

        return $count;
    }

    /**
     * Splits a dump into statements. Understands quoted strings (with backslash escapes),
     * backtick identifiers, "-- " and "#" line comments and /* *\/ comments
     * (MySQL's /*!40101 ... *\/ executable comments are kept as statements).
     *
     * @param  resource  $fh
     * @return \Generator<string>
     */
    public function statements($fh, int &$read = 0): \Generator
    {
        $stmt = '';
        $quote = null;          // current string delimiter: ', " or `
        $inBlockComment = false;
        $keepBlock = false;     // executable /*! comment

        while (($line = fgets($fh)) !== false) {
            $read += strlen($line);

            if ($quote === null && ! $inBlockComment && trim($stmt) === '') {
                $t = ltrim($line);
                if ($t === '' || str_starts_with($t, '-- ') || rtrim($t) === '--' || str_starts_with($t, '#')) {
                    continue;
                }
            }

            $len = strlen($line);
            $i = 0;
            while ($i < $len) {
                if ($inBlockComment) {
                    $end = strpos($line, '*/', $i);
                    if ($end === false) {
                        if ($keepBlock) {
                            $stmt .= substr($line, $i);
                        }
                        $i = $len;
                        break;
                    }
                    if ($keepBlock) {
                        $stmt .= substr($line, $i, $end + 2 - $i);
                    }
                    $i = $end + 2;
                    $inBlockComment = false;

                    continue;
                }

                if ($quote !== null) {
                    $span = strcspn($line, '\\'.$quote, $i);
                    $stmt .= substr($line, $i, $span);
                    $i += $span;
                    if ($i >= $len) {
                        break;
                    }
                    $ch = $line[$i];
                    if ($ch === '\\' && $quote !== '`') {
                        $stmt .= substr($line, $i, 2);
                        $i += 2;

                        continue;
                    }
                    if ($ch === $quote) {
                        // doubled quote = escaped quote
                        if ($i + 1 < $len && $line[$i + 1] === $quote) {
                            $stmt .= $quote.$quote;
                            $i += 2;

                            continue;
                        }
                        $stmt .= $ch;
                        $quote = null;
                        $i++;

                        continue;
                    }
                    $stmt .= $ch;
                    $i++;

                    continue;
                }

                $span = strcspn($line, "'\"`;-#/", $i);
                $stmt .= substr($line, $i, $span);
                $i += $span;
                if ($i >= $len) {
                    break;
                }
                $ch = $line[$i];

                if ($ch === "'" || $ch === '"' || $ch === '`') {
                    $quote = $ch;
                    $stmt .= $ch;
                    $i++;
                } elseif ($ch === ';') {
                    $sql = trim($stmt);
                    if ($sql !== '') {
                        yield $sql;
                    }
                    $stmt = '';
                    $i++;
                } elseif ($ch === '-' && substr($line, $i, 3) === '-- ' || ($ch === '-' && substr($line, $i) === "--\n")) {
                    $i = $len; // line comment
                } elseif ($ch === '#') {
                    $i = $len;
                } elseif ($ch === '/' && ($line[$i + 1] ?? '') === '*') {
                    $inBlockComment = true;
                    $keepBlock = ($line[$i + 2] ?? '') === '!';
                    if ($keepBlock) {
                        $stmt .= '/*';
                    }
                    $i += 2;
                } else {
                    $stmt .= $ch;
                    $i++;
                }
            }
        }

        $sql = trim($stmt);
        if ($sql !== '') {
            yield $sql;
        }
    }
}
