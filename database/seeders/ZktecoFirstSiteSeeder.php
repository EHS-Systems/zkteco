<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Site;
use Illuminate\Database\Seeder;

class ZktecoFirstSiteSeeder extends Seeder
{
    /**
     * Registra la primera sucursal (la que está en tu red local) y su K40.
     * Ajusta la IP a la real del equipo antes de ejecutar.
     */
    public function run(): void
    {
        $site = Site::updateOrCreate(
            ['code' => 'MATRIZ'],
            ['name' => 'Sucursal Matriz', 'is_active' => true]
        );

        Device::updateOrCreate(
            ['code' => 'MATRIZ-01'],
            [
                'site_id'   => $site->id,
                'name'      => 'Checador entrada principal',
                'model'     => 'K40',
                'ip'        => env('ZKTECO_IP', '192.168.1.201'), // <-- ajusta a tu IP real
                'port'      => (int) env('ZKTECO_PORT', 4370),
                'is_active' => true,
            ]
        );
    }
}
