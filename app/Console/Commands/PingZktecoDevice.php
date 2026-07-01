<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\Zkteco\ZktecoService;
use Illuminate\Console\Command;

class PingZktecoDevice extends Command
{
    /**
     * Prueba la conexión a un equipo sin guardar nada.
     *   php artisan zkteco:ping --device=MATRIZ-01
     *   php artisan zkteco:ping --ip=192.168.1.201 --port=4370
     */
    protected $signature = 'zkteco:ping
                            {--device= : Código del equipo registrado en la BD}
                            {--ip= : IP directa (si no usas un equipo de la BD)}
                            {--port=4370 : Puerto (default 4370)}';

    protected $description = 'Prueba la conexión a un checador ZKTeco y muestra su información';

    public function handle(ZktecoService $zkteco): int
    {
        if ($code = $this->option('device')) {
            $device = Device::where('code', $code)->first();
            if (! $device) {
                $this->error("No existe un equipo con código '{$code}'.");
                return self::FAILURE;
            }
        } else {
            // Equipo "al vuelo" para la prueba inicial, sin sembrar la BD.
            $device = new Device([
                'code' => 'TEST',
                'ip'   => $this->option('ip') ?: config('zkteco.default.ip'),
                'port' => (int) $this->option('port'),
            ]);
        }

        $this->line("Conectando a {$device->ip}:{$device->port}...");

        try {
            $info = $zkteco->fetchInfo($device);

            $this->info('✓ Conexión exitosa.');
            $this->table(
                ['Campo', 'Valor'],
                [
                    ['Número de serie', $info['serial_number'] ?? '—'],
                    ['Hora del equipo', $info['device_time'] ?? '—'],
                    ['Versión firmware', $info['version'] ?? '—'],
                ]
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('✗ '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
