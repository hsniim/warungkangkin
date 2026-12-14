<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupWarungCommand extends Command
{
      protected $signature = 'warung:backup {--keep=14 : Jumlah hari penyimpanan file backup}';
      protected $description = 'Backup database (streaming mysqldump + gzip) dan arsip foto storage publik';

      public function handle(): int
      {
            $backupDir = storage_path('app/private/backups');
            File::ensureDirectoryExists($backupDir);

            $timestamp = now('Asia/Jakarta')->format('Ymd-His');
            $connection = config('database.default');
            $dbConfig = config("database.connections.{$connection}");

            if (! in_array($dbConfig['driver'] ?? '', ['mysql', 'mariadb'], true)) {
                  $this->warn('Driver database bukan MySQL/MariaDB, melewati dump SQL.');
            } else {
                  $sqlFile = "{$backupDir}/db-{$timestamp}.sql.gz";

                  $command = sprintf(
                        'mysqldump --single-transaction --quick --lock-tables=false -h %s -P %s -u %s %s | gzip > %s',
                        escapeshellarg((string) ($dbConfig['host'] ?? '127.0.0.1')),
                        escapeshellarg((string) ($dbConfig['port'] ?? '3306')),
                        escapeshellarg((string) ($dbConfig['username'] ?? 'root')),
                        escapeshellarg((string) ($dbConfig['database'] ?? '')),
                        escapeshellarg($sqlFile)
                  );

                  $process = Process::fromShellCommandline($command, base_path(), [
                        'MYSQL_PWD' => (string) ($dbConfig['password'] ?? ''),
                  ]);
                  $process->setTimeout(300);
                  $process->run();

                  if (! $process->isSuccessful()) {
                        $this->error('Gagal membuat backup database: ' . $process->getErrorOutput());
                        return self::FAILURE;
                  }

                  $this->info("Database berhasil dibackup: {$sqlFile}");
            }

            $publicStorage = storage_path('app/public');
            if (File::isDirectory($publicStorage)) {
                  $mediaFile = "{$backupDir}/media-{$timestamp}.tar.gz";
                  $tarProcess = new Process(['tar', '-czf', $mediaFile, '-C', $publicStorage, '.']);
                  $tarProcess->setTimeout(300);
                  $tarProcess->run();

                  if ($tarProcess->isSuccessful()) {
                        $this->info("Media publik berhasil diarsipkan: {$mediaFile}");
                  } else {
                        $this->warn('Arsip media melewati beberapa file: ' . $tarProcess->getErrorOutput());
                  }
            }

            $keepDays = max(1, (int) $this->option('keep'));
            $cutoff = now()->subDays($keepDays)->getTimestamp();

            foreach (File::files($backupDir) as $file) {
                  if ($file->getMTime() < $cutoff) {
                        File::delete($file->getPathname());
                  }
            }

            $this->info("Pembersihan backup lebih lama dari {$keepDays} hari selesai.");

            return self::SUCCESS;
      }
}