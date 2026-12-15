<?php

namespace App\Console\Commands;

use App\Services\MysqlDumpImporter;
use Illuminate\Console\Command;
use Throwable;

/**
 * Mengimpor data 4 tabel inti dari fadilamart.sql ke koneksi target (mis. Supabase PostgreSQL).
 */
class ImportMysqlDumpCommand extends Command
{
    protected $signature = 'fadilamart:import-sql
        {--path= : Lokasi file SQL dump (default: fadilamart.sql di root project)}
        {--connection= : Nama koneksi database target (default: koneksi aktif pada environment)}
        {--dry-run : Simulasikan pembacaan dan pengecekan duplikat tanpa menulis ke database}';

    protected $description = 'Impor data users, categories, products, dan stock_transactions dari fadilamart.sql secara aman dan idempoten.';

    public function handle(MysqlDumpImporter $importer): int
    {
        $path = (string) ($this->option('path') ?: base_path('fadilamart.sql'));
        $connection = $this->option('connection') ?: null;
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun ? 'Mode simulasi (--dry-run): tidak ada data yang ditulis.' : 'Memulai impor data ke database target...');

        try {
            $result = $importer->import($path, $connection, $dryRun);
        } catch (Throwable $e) {
            $this->error('Impor dibatalkan (transaksi di-rollback): '.$e->getMessage());

            return self::FAILURE;
        }

        $this->line("Driver: {$result['driver']} | Database: {$result['database']}");

        $rows = [];
        foreach ($result['tables'] as $table => $stats) {
            $rows[] = [
                $table,
                $stats['parsed'],
                $stats['inserted'],
                $stats['skipped'],
                $stats['verified_total'],
                $stats['sequence_synced'] ? 'Ya' : 'Tidak',
            ];
        }

        $this->table(
            ['Tabel', 'Terbaca (SQL)', 'Diimpor', 'Dilewati (Duplikat)', 'Total Terverifikasi di DB', 'Sequence Sync'],
            $rows
        );

        return self::SUCCESS;
    }
}
