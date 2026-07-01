<?php

namespace App\Services\Zkteco;

use App\Models\Device;
use Rats\Zkteco\Lib\ZKTeco;
use RuntimeException;

/**
 * Aísla TODA la comunicación con el hardware ZKTeco detrás de esta clase.
 * Si algún día cambias de librería (rats/zkteco -> otra), sólo tocas este archivo.
 */
class ZktecoService
{
    /**
     * Descarga los marcajes crudos de un equipo.
     *
     * @return array<int, array{biometric_id:string, punched_at:string, verify_state:int, punch_type:int}>
     */
    public function pullAttendance(Device $device): array
    {
        $zk = $this->connect($device);

        try {
            // Buena práctica: pausar el equipo mientras se lee el buffer.
            $zk->disableDevice();

            $raw = $zk->getAttendance(); // [ ['uid','id','state','timestamp','type'], ... ]

            $zk->enableDevice();

            if (config('zkteco.sync.clear_device_after_sync')) {
                $zk->clearAttendance();
            }

            return $this->normalize(is_array($raw) ? $raw : []);
        } finally {
            // Siempre cerramos el socket, haya o no excepción.
            $zk->disconnect();
        }
    }

    /** Lee metadatos útiles del equipo (para validar la conexión / guardar el serial). */
    public function fetchInfo(Device $device): array
    {
        $zk = $this->connect($device);

        try {
            return [
                'serial_number' => method_exists($zk, 'serialNumber') ? @$zk->serialNumber() : null,
                'device_time'   => method_exists($zk, 'getTime') ? @$zk->getTime() : null,
                'version'       => method_exists($zk, 'version') ? @$zk->version() : null,
            ];
        } finally {
            $zk->disconnect();
        }
    }

    /** Establece la conexión TCP con reintentos. */
    protected function connect(Device $device): ZKTeco
    {
        $retries = max(1, (int) config('zkteco.sync.connect_retries', 2));
        $lastError = null;

        for ($attempt = 1; $attempt <= $retries; $attempt++) {
            try {
                $zk = new ZKTeco($device->ip, (int) $device->port);

                if ($zk->connect()) {
                    return $zk;
                }
                $lastError = 'connect() devolvió false';
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }

            // Pequeña espera entre intentos.
            usleep(300_000);
        }

        throw new RuntimeException(
            "No se pudo conectar al equipo {$device->code} ({$device->ip}:{$device->port}). Último error: {$lastError}"
        );
    }

    /**
     * Convierte la estructura cruda de la librería a la nuestra.
     * La librería entrega: uid, id, state, timestamp, type.
     */
    protected function normalize(array $raw): array
    {
        $out = [];

        foreach ($raw as $row) {
            if (! isset($row['id'], $row['timestamp'])) {
                continue;
            }

            $out[] = [
                'biometric_id' => (string) $row['id'],
                'punched_at'   => (string) $row['timestamp'],
                'verify_state' => isset($row['state']) ? (int) $row['state'] : null,
                'punch_type'   => isset($row['type']) ? (int) $row['type'] : null,
            ];
        }

        return $out;
    }
}
