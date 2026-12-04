<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

class BackupController extends Controller
{
    /**
     * Path direktori tempat menyimpan file backup.
     */
    private function getBackupPath()
    {
        $path = storage_path('app/private/backups');
        File::ensureDirectoryExists($path, 0700, true);

        return $path;
    }

    /**
     * Menampilkan daftar backup.
     */
    public function index()
    {
        $backupDir = $this->getBackupPath();
        $files = File::files($backupDir);
        $backups = [];

        foreach ($files as $file) {
            // Hanya ambil file dengan ekstensi .sqlite atau .db
            if (in_array($file->getExtension(), ['sqlite', 'db'])) {
                $backups[] = [
                    'filename'    => $file->getFilename(),
                    'size'        => $file->getSize(),
                    'modified_at' => \Carbon\Carbon::createFromTimestamp($file->getMTime()),
                ];
            }
        }

        // Urutkan backup terbaru di paling atas
        usort($backups, function ($a, $b) {
            return $b['modified_at']->timestamp <=> $a['modified_at']->timestamp;
        });

        $latestBackup = count($backups) > 0 ? $backups[0] : null;

        return view('backup.index', compact('backups', 'latestBackup'));
    }

    /**
     * Proses pembuatan backup file SQLite.
     */
    public function store(Request $request)
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Automatic backup currently supports SQLite only.');
        }

        $configuredPath = $connection->getDatabaseName();
        if ($configuredPath === ':memory:') {
            throw new RuntimeException('An in-memory SQLite database cannot be backed up.');
        }

        $databasePath = realpath($configuredPath) ?: realpath(base_path($configuredPath));
        if (!$databasePath || !File::isFile($databasePath)) {
            throw new RuntimeException('The configured SQLite database file could not be resolved.');
        }
        if (DB::transactionLevel() > 0) {
            throw new RuntimeException('Database backup cannot run inside an open transaction.');
        }

        $backupDir = $this->getBackupPath();
        $backupFileName = 'backup_terapos_' . now()->format('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(3)) . '.sqlite';
        $destinationPath = $backupDir . DIRECTORY_SEPARATOR . $backupFileName;
        $escapedPath = str_replace("'", "''", $destinationPath);
        $connection->statement("VACUUM INTO '{$escapedPath}'");

        $backup = new PDO('sqlite:' . $destinationPath);
        $backup->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if ($backup->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
            || $backup->query('PRAGMA foreign_key_check')->fetchAll()) {
            File::delete($destinationPath);
            throw new RuntimeException('The generated SQLite backup failed integrity verification.');
        }

        return redirect()->back()->with('success', "Backup database berhasil dibuat: {$backupFileName}");
    }

    /**
     * Download file backup.
     */
    public function download($filename)
    {
        $cleanFilename = basename($filename);
        $filePath = $this->getBackupPath() . DIRECTORY_SEPARATOR . $cleanFilename;

        abort_unless(strtolower(pathinfo($cleanFilename, PATHINFO_EXTENSION)) === 'sqlite' && File::isFile($filePath), 404);

        return response()->download($filePath);
    }
}
