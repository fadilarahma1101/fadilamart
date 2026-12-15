<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Mengimpor data 4 tabel inti dari dump phpMyAdmin MySQL (fadilamart.sql) ke PostgreSQL/SQL secara aman.
 */
class MysqlDumpImporter
{
    /**
     * Urutan import wajib berdasarkan dependensi foreign key.
     *
     * @var list<string>
     */
    public const ALLOWED_TABLES = [
        'users',
        'categories',
        'products',
        'stock_transactions',
    ];

    /**
     * Baca dan impor data dari file SQL dump ke koneksi database target.
     *
     * @return array{
     *     driver: string,
     *     database: string,
     *     dry_run: bool,
     *     tables: array<string, array{parsed: int, inserted: int, skipped: int, verified_total: int, sequence_synced: bool}>
     * }
     */
    public function import(string $sqlFilePath, ?string $connectionName = null, bool $dryRun = false): array
    {
        if (! is_file($sqlFilePath) || ! is_readable($sqlFilePath)) {
            throw new RuntimeException("File SQL tidak ditemukan atau tidak dapat dibaca: {$sqlFilePath}");
        }

        $sql = file_get_contents($sqlFilePath);
        if ($sql === false) {
            throw new RuntimeException("Gagal membaca isi file: {$sqlFilePath}");
        }

        $parsedByTable = $this->parseAllowedInserts($sql);
        $conn = DB::connection($connectionName);
        $driver = $conn->getDriverName();
        $database = (string) $conn->getDatabaseName();
        $schema = Schema::connection($connectionName);

        foreach (self::ALLOWED_TABLES as $table) {
            if (! $schema->hasTable($table)) {
                throw new RuntimeException("Tabel '{$table}' belum tersedia di database target. Jalankan migration terlebih dahulu.");
            }
        }

        $report = [];

        if ($dryRun) {
            foreach (self::ALLOWED_TABLES as $table) {
                $rows = $parsedByTable[$table] ?? [];
                $existingIds = $this->fetchExistingIds($conn, $table, $rows);
                $skipped = count(array_filter($rows, fn (array $r) => isset($r['id']) && isset($existingIds[(string) $r['id']])));

                $report[$table] = [
                    'parsed' => count($rows),
                    'inserted' => count($rows) - $skipped,
                    'skipped' => $skipped,
                    'verified_total' => (int) $conn->table($table)->count(),
                    'sequence_synced' => false,
                ];
            }

            return [
                'driver' => $driver,
                'database' => $database,
                'dry_run' => true,
                'tables' => $report,
            ];
        }

        $conn->transaction(function () use ($conn, $driver, $parsedByTable, &$report) {
            foreach (self::ALLOWED_TABLES as $table) {
                $rows = $parsedByTable[$table] ?? [];
                $existingIds = $this->fetchExistingIds($conn, $table, $rows);

                $toInsert = [];
                $skipped = 0;

                foreach ($rows as $row) {
                    if (isset($row['id']) && isset($existingIds[(string) $row['id']])) {
                        $skipped++;
                        continue;
                    }

                    $toInsert[] = $this->normalizeRow($table, $row);
                }

                if ($toInsert !== []) {
                    foreach (array_chunk($toInsert, 100) as $chunk) {
                        $conn->table($table)->insert($chunk);
                    }
                }

                $sequenceSynced = false;
                if ($driver === 'pgsql') {
                    $conn->statement(
                        "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), true)",
                        [$table]
                    );
                    $sequenceSynced = true;
                }

                $report[$table] = [
                    'parsed' => count($rows),
                    'inserted' => count($toInsert),
                    'skipped' => $skipped,
                    'verified_total' => (int) $conn->table($table)->count(),
                    'sequence_synced' => $sequenceSynced,
                ];
            }
        });

        return [
            'driver' => $driver,
            'database' => $database,
            'dry_run' => false,
            'tables' => $report,
        ];
    }

    /**
     * Ekstrak seluruh statement INSERT hanya untuk 4 tabel yang diizinkan.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function parseAllowedInserts(string $sql): array
    {
        $result = array_fill_keys(self::ALLOWED_TABLES, []);
        $statements = $this->splitSqlStatements($sql);

        foreach ($statements as $statement) {
            if (! preg_match('/^\s*INSERT\s+INTO\s+`?([a-zA-Z0-9_]+)`?\s*\(([^)]+)\)\s*VALUES\s*(.+)$/is', $statement, $matches)) {
                continue;
            }

            $table = strtolower($matches[1]);
            if (! in_array($table, self::ALLOWED_TABLES, true)) {
                continue;
            }

            $columns = array_map(
                static fn (string $col) => trim(str_replace('`', '', $col)),
                explode(',', $matches[2])
            );

            $tuples = $this->parseValueTuples($matches[3]);
            foreach ($tuples as $values) {
                if (count($values) !== count($columns)) {
                    throw new RuntimeException("Jumlah kolom tidak cocok pada tabel '{$table}'.");
                }

                $row = array_combine($columns, $values);
                $result[$table][] = $row;
            }
        }

        return $result;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, true>
     */
    private function fetchExistingIds($conn, string $table, array $rows): array
    {
        $ids = array_values(array_filter(
            array_map(static fn (array $r) => $r['id'] ?? null, $rows),
            static fn ($id) => $id !== null
        ));

        if ($ids === []) {
            return [];
        }

        $existing = [];
        foreach ($conn->table($table)->whereIn('id', $ids)->pluck('id') as $id) {
            $existing[(string) $id] = true;
        }

        return $existing;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(string $table, array $row): array
    {
        if ($table === 'users' && array_key_exists('aktif', $row)) {
            $raw = $row['aktif'];
            $row['aktif'] = in_array($raw, [1, '1', true, 'true', 'TRUE'], true);
        }

        return $row;
    }

    /**
     * Pecah SQL menjadi statement individual dengan memperhatikan string literal.
     *
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inString = false;
        $escapeNext = false;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];

            if ($inString) {
                $current .= $ch;
                if ($escapeNext) {
                    $escapeNext = false;
                } elseif ($ch === '\\') {
                    $escapeNext = true;
                } elseif ($ch === "'") {
                    if ($i + 1 < $length && $sql[$i + 1] === "'") {
                        $current .= $sql[$i + 1];
                        $i++;
                    } else {
                        $inString = false;
                    }
                }
                continue;
            }

            // Lewati komentar baris '-- ...'
            if ($ch === '-' && $i + 1 < $length && $sql[$i + 1] === '-') {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($ch === "'") {
                $inString = true;
                $current .= $ch;
                continue;
            }

            if ($ch === ';') {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $current = '';
                continue;
            }

            $current .= $ch;
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }

    /**
     * Parse daftar tuple VALUES (...), (...) menjadi array PHP bertipe tepat.
     *
     * @return list<list<mixed>>
     */
    private function parseValueTuples(string $valuesSection): array
    {
        $tuples = [];
        $length = strlen($valuesSection);
        $i = 0;

        while ($i < $length) {
            while ($i < $length && ($valuesSection[$i] === ' ' || $valuesSection[$i] === "\n" || $valuesSection[$i] === "\r" || $valuesSection[$i] === "\t" || $valuesSection[$i] === ',')) {
                $i++;
            }
            if ($i >= $length || $valuesSection[$i] !== '(') {
                break;
            }

            $i++; // lewati '('
            $row = [];

            while ($i < $length) {
                while ($i < $length && ($valuesSection[$i] === ' ' || $valuesSection[$i] === "\n" || $valuesSection[$i] === "\r" || $valuesSection[$i] === "\t")) {
                    $i++;
                }

                if ($i < $length && $valuesSection[$i] === "'") {
                    $i++; // lewati pembuka '
                    $str = '';
                    while ($i < $length) {
                        $ch = $valuesSection[$i];
                        if ($ch === '\\' && $i + 1 < $length) {
                            $next = $valuesSection[$i + 1];
                            $str .= match ($next) {
                                'n' => "\n",
                                'r' => "\r",
                                't' => "\t",
                                default => $next,
                            };
                            $i += 2;
                            continue;
                        }
                        if ($ch === "'") {
                            if ($i + 1 < $length && $valuesSection[$i + 1] === "'") {
                                $str .= "'";
                                $i += 2;
                                continue;
                            }
                            $i++; // lewati penutup '
                            break;
                        }
                        $str .= $ch;
                        $i++;
                    }
                    $row[] = $str;
                } else {
                    $token = '';
                    while ($i < $length && $valuesSection[$i] !== ',' && $valuesSection[$i] !== ')') {
                        $token .= $valuesSection[$i];
                        $i++;
                    }
                    $token = trim($token);
                    if (strcasecmp($token, 'NULL') === 0) {
                        $row[] = null;
                    } elseif (preg_match('/^-?\d+$/', $token)) {
                        $row[] = (int) $token;
                    } elseif (is_numeric($token)) {
                        $row[] = $token;
                    } else {
                        $row[] = $token;
                    }
                }

                while ($i < $length && ($valuesSection[$i] === ' ' || $valuesSection[$i] === "\n" || $valuesSection[$i] === "\r" || $valuesSection[$i] === "\t")) {
                    $i++;
                }

                if ($i < $length && $valuesSection[$i] === ',') {
                    $i++;
                    continue;
                }

                if ($i < $length && $valuesSection[$i] === ')') {
                    $i++;
                    break;
                }
            }

            $tuples[] = $row;
        }

        return $tuples;
    }
}
