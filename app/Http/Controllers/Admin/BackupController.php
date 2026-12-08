<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

/**
 * Backup y restauración de la base de datos (solo admin).
 * Usa mysqldump/mysql de MariaDB para generar y restaurar un dump SQL.
 */
class BackupController extends Controller
{
    public function descargar()
    {
        $c = config('database.connections.mariadb');
        $nombre = 'backup-'.now()->format('Y-m-d-H-i').'.sql';
        $ruta = storage_path('app/'.$nombre);

        $comando = sprintf(
            'mysqldump --user=%s --password=%s --host=%s --port=%s --single-transaction --quick %s > %s',
            escapeshellarg((string) $c['username']),
            escapeshellarg((string) $c['password']),
            escapeshellarg((string) $c['host']),
            escapeshellarg((string) $c['port']),
            escapeshellarg((string) $c['database']),
            escapeshellarg($ruta),
        );

        $process = Process::fromShellCommandline($comando, null, null, null, 300);
        $process->run();

        if (! $process->isSuccessful()) {
            return back()->with('error', 'No se pudo generar el backup: '.trim($process->getErrorOutput()));
        }

        return response()->download($ruta, $nombre)->deleteFileAfterSend(true);
    }

    public function importar(Request $request)
    {
        $request->validate([
            'backup' => ['required', 'file', 'mimes:sql,txt', 'max:102400'],
        ]);

        $c = config('database.connections.mariadb');
        $archivo = $request->file('backup')->getRealPath();

        $comando = sprintf(
            'mysql --user=%s --password=%s --host=%s --port=%s %s < %s',
            escapeshellarg((string) $c['username']),
            escapeshellarg((string) $c['password']),
            escapeshellarg((string) $c['host']),
            escapeshellarg((string) $c['port']),
            escapeshellarg((string) $c['database']),
            escapeshellarg((string) $archivo),
        );

        $process = Process::fromShellCommandline($comando, null, null, null, 600);
        $process->run();

        if (! $process->isSuccessful()) {
            return back()->with('error', 'Error al importar: '.trim($process->getErrorOutput()));
        }

        return back()->with('success', 'Backup importado correctamente.');
    }
}
