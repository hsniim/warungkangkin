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

            // Bukti bayar bersifat pribadi (disk privat), ikut dicadangkan
            $proofStorage = storage_path('app/private/payment-proofs');
            if (File::isDirectory($proofStorage)) {
                  $proofFile = "{$backupDir}/proofs-{$timestamp}.tar.gz";
                  $proofTar = new Process(['tar', '-czf', $proofFile, '-C', storage_path('app/private'), 'payment-proofs']);
                  $proofTar->setTimeout(300);
                  $proofTar->run();

                  if ($proofTar->isSuccessful()) {
                        $this->info("Bukti bayar privat berhasil diarsipkan: {$proofFile}");
                  } else {
                        $this->warn('Arsip bukti bayar melewati beberapa file: ' . $proofTar->getErrorOutput());
                  }
            }

            // Enkripsi (opsional) dan salinan kedua (opsional)
            $passphrase = (string) config('warung.backup.passphrase', '');
            $copyTo = (string) config('warung.backup.copy_to', '');
            $fresh = array_filter(File::glob("{$backupDir}/*-{$timestamp}.*") ?: [], fn($f) => ! str_ends_with($f, '.enc'));

            foreach ($fresh as $file) {
                  $final = $file;

                  if ($passphrase !== '') {
                        $enc = new Process(
                              ['openssl', 'enc', '-aes-256-cbc', '-pbkdf2', '-salt', '-pass', 'env:WARUNG_BACKUP_PASS', '-in', $file, '-out', $file . '.enc'],
                              null,
                              ['WARUNG_BACKUP_PASS' => $passphrase]
                        );
                        $enc->setTimeout(300);
                        $enc->run();

                        if ($enc->isSuccessful()) {
                              File::delete($file);
                              $final = $file . '.enc';
                        } else {
                              $this->warn('Enkripsi gagal, berkas dibiarkan tanpa enkripsi: ' . basename($file));
                        }
                  }

                  if ($copyTo !== '') {
                        if (File::isDirectory($copyTo) && is_writable($copyTo)) {
                              File::copy($final, rtrim($copyTo, '/') . '/' . basename($final));
                        } else {
                              $this->warn("Folder salinan kedua tidak dapat ditulis: {$copyTo}");
                        }
                  }
            }

            $keepDays = max(1, (int) $this->option('keep'));
            $cutoff = now()->subDays($keepDays)->getTimestamp();

            foreach (File::files($backupDir) as $file) {
                  if ($file->getMTime() < $cutoff) {
                        File::delete($file->getPathname());
                  }
            }

            if ($copyTo !== '' && File::isDirectory($copyTo)) {
                  foreach (File::files($copyTo) as $file) {
                        if (preg_match('/^(db|media|proofs)-\d{8}-\d{6}\./', $file->getFilename()) && $file->getMTime() < $cutoff) {
                              File::delete($file->getPathname());
                        }
                  }
            }

            $this->info("Pembersihan backup lebih lama dari {$keepDays} hari selesai.");

            return self::SUCCESS;
      }
}