<?php

namespace App\Console\Commands;

use App\Models\AttendanceLog;
use App\Models\BiometricEnrollment;
use App\Models\Device;
use App\Services\Zkteco\ZktecoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncZktecoAttendance extends Command
{
    /**
     * Ejemplos:
     *   php artisan zkteco:sync                 (todos los equipos activos)
     *   php artisan zkteco:sync --device=MATRIZ-01
     */
    protected $signature = 'zkteco:sync
                            {--device= : Código de un equipo específico a sincronizar}';

    protected $description = 'Descarga los marcajes de los checadores ZKTeco y los guarda en la base de datos';

    public function handle(ZktecoService $zkteco): int
    {
        $query = Device::query()->where('is_active', true);

        if ($code = $this->option('device')) {
            $query->where('code', $code);
        }

        $devices = $query->get();

        if ($devices->isEmpty()) {
            $this->warn('No hay equipos activos que sincronizar.');
            return self::SUCCESS;
        }

        $hadError = false;

        foreach ($devices as $device) {
            $this->line("→ Sincronizando <info>{$device->code}</info> ({$device->ip}:{$device->port})...");

            try {
                $records = $zkteco->pullAttendance($device);
                $stats   = $this->store($device, $records);

                $device->update(['last_synced_at' => now()]);

                $this->info(
                    "  ✓ {$device->code}: {$stats['received']} marcajes recibidos, ".
                    "{$stats['inserted']} nuevos, {$stats['skipped']} ya existían."
                );
            } catch (\Throwable $e) {
                $hadError = true;
                $this->error("  ✗ {$device->code}: {$e->getMessage()}");
                report($e); // queda en los logs de Laravel para diagnóstico
            }
        }

        return $hadError ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Guarda los marcajes de forma idempotente.
     *
     * @param  array<int, array>  $records
     * @return array{received:int, inserted:int, skipped:int}
     */
    protected function store(Device $device, array $records): array
    {
        // Mapa biometric_id -> employee_id para este equipo (resuelve la identidad).
        $map = BiometricEnrollment::where('device_id', $device->id)
            ->pluck('employee_id', 'biometric_id');

        $inserted = 0;
        $skipped  = 0;

        foreach ($records as $r) {
            // updateOrCreate sobre el índice único => no duplica al re-leer.
            $log = AttendanceLog::firstOrNew([
                'device_id'    => $device->id,
                'biometric_id' => $r['biometric_id'],
                'punched_at'   => $r['punched_at'],
            ]);

            if ($log->exists) {
                $skipped++;
                continue;
            }

            $log->fill([
                'employee_id'  => $map[$r['biometric_id']] ?? null,
                'verify_state' => $r['verify_state'] ?? null,
                'punch_type'   => $r['punch_type'] ?? null,
            ])->save();

            $inserted++;
        }

        return [
            'received' => count($records),
            'inserted' => $inserted,
            'skipped'  => $skipped,
        ];
    }
}
