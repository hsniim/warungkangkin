<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup';

    protected $description = 'Membuat salinan cadangan database terkompresi (.sql.gz) dan menyimpan 7 hari terakhir';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $filename = 'warungkangkin-' . now('Asia/Jakarta')->format('Y-m-d_His') . '.sql.gz';
        $filepath = $backupDir . '/' . $filename;

        $pdo = DB::connection()->getPdo();
        $tables = DB::select('SHOW TABLES');

        $sql = "-- Backup Database Warung Kangkin\n";
        $sql .= "-- Waktu: " . now('Asia/Jakarta')->toDateTimeString() . " WIB\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $tableObj) {
            $table = array_values((array) $tableObj)[0];
            $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $createSql = array_values($createRow)[1] ?? '';

            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $rowArr = (array) $row;
                $columns = implode('`, `', array_keys($rowArr));
                $values = array_map(function ($val) use ($pdo) {
                    if ($val === null) {
                        return 'NULL';
                    }

                    return $pdo->quote((string) $val);
                }, array_values($rowArr));

                $sql .= "INSERT INTO `{$table}` (`{$columns}`) VALUES (" . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $compressed = gzencode($sql, 6);
        File::put($filepath, $compressed !== false ? $compressed : $sql);

        // Hapus file backup yang lebih lama dari 7 hari
        $cutoff = now()->subDays(7)->getTimestamp();
        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }

        $this->info("Backup terkompresi tersimpan di: storage/app/backups/{$filename}");

        return self::SUCCESS;
    }
}