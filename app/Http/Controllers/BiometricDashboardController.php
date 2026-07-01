<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\BiometricEnrollment;
use App\Models\Device;
use App\Models\Employee;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Panel de exploración de todo lo que el checador dejó en la base de datos.
 *
 * Objetivo: NO es un reporte final. Es una vista de "materia prima" para que
 * puedas ver qué hay, con qué calidad, y decidir qué reportes vale la pena
 * construir después (asistencia, incidencias, horas, etc.).
 *
 * Todo es de sólo lectura.
 */
class BiometricDashboardController extends Controller
{
    public function index(Request $request)
    {
        // --- 1. Filtros que llegan por querystring -------------------------
        $filters = [
            'site_id'     => $request->integer('site_id') ?: null,
            'device_id'   => $request->integer('device_id') ?: null,
            'employee_id' => $request->integer('employee_id') ?: null,
            'punch_type'  => $request->input('punch_type', ''),
            'from'        => $request->date('from')?->toDateString(),
            'to'          => $request->date('to')?->toDateString(),
        ];

        // --- 2. Consulta base de marcajes, ya filtrada ---------------------
        $logsQuery = AttendanceLog::query()
            ->with(['device.site', 'employee'])
            ->forSite($filters['site_id'])
            ->forDevice($filters['device_id'])
            ->forEmployee($filters['employee_id'])
            ->ofPunchType($filters['punch_type'])
            ->betweenDates($filters['from'], $filters['to']);

        // Tabla principal paginada (conserva los filtros en los links).
        $logs = (clone $logsQuery)
            ->latest('punched_at')
            ->paginate(25)
            ->withQueryString();

        // --- 3. KPIs de cabecera (sobre TODO, sin filtrar) -----------------
        $range = AttendanceLog::selectRaw('MIN(punched_at) as first, MAX(punched_at) as last')->first();

        $kpis = [
            'total_marcajes'   => AttendanceLog::count(),
            'marcajes_hoy'     => AttendanceLog::whereDate('punched_at', today())->count(),
            'sin_mapear'       => AttendanceLog::unmapped()->count(),
            'empleados'        => Employee::where('is_active', true)->count(),
            'sucursales'       => Site::where('is_active', true)->count(),
            'dispositivos'     => Device::where('is_active', true)->count(),
            'primer_marcaje'   => $range?->first,
            'ultimo_marcaje'   => $range?->last,
            'coincidencias'    => (clone $logsQuery)->count(), // cuántos entran con los filtros actuales
        ];

        // --- 4. Distribución por tipo de marcaje (respeta filtros) ---------
        $porTipo = (clone $logsQuery)
            ->select('punch_type', DB::raw('COUNT(*) as total'))
            ->groupBy('punch_type')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                $map = config('zkteco.punch_types', []);
                $row->etiqueta = $map[$row->punch_type] ?? 'sin_definir';
                return $row;
            });

        // --- 5. Marcajes por día, últimos 14 días (respeta filtros) --------
        $porDia = (clone $logsQuery)
            ->select(DB::raw('DATE(punched_at) as dia'), DB::raw('COUNT(*) as total'))
            ->where('punched_at', '>=', now()->subDays(14)->startOfDay())
            ->groupBy('dia')
            ->orderBy('dia')
            ->get();
        $maxDia = (int) ($porDia->max('total') ?: 1); // para dibujar las barras

        // --- 6. Biométricos que aparecen en marcajes pero NO tienen empleado
        //         (esto es oro: te dice a quién falta dar de alta/enrolar) --
        $sinMapear = AttendanceLog::unmapped()
            ->select('device_id', 'biometric_id', DB::raw('COUNT(*) as total'), DB::raw('MAX(punched_at) as ultimo'))
            ->with('device.site')
            ->groupBy('device_id', 'biometric_id')
            ->orderByDesc('total')
            ->limit(50)
            ->get();

        // --- 7. Contenido crudo del resto de tablas (vistas previas) -------
        $tablas = [
            'sites'                 => Site::withCount('devices', 'employees')->get(),
            'devices'               => Device::with('site')->get(),
            'employees'             => Employee::with('site')->latest()->limit(50)->get(),
            'biometric_enrollments' => BiometricEnrollment::with(['device.site', 'employee'])->get(),
        ];

        // --- 8. Listas para los selectores de filtro -----------------------
        $opciones = [
            'sites'       => Site::orderBy('name')->get(['id', 'name', 'code']),
            'devices'     => Device::with('site')->orderBy('name')->get(),
            'employees'   => Employee::orderBy('full_name')->get(['id', 'full_name', 'employee_number']),
            'punch_types' => config('zkteco.punch_types', []),
        ];

        // --- 9. Reportes sugeridos según lo que hay en los datos -----------
        $sugerencias = $this->sugerenciasDeReportes($kpis, $porTipo);

        return view('biometrico.dashboard', compact(
            'logs', 'kpis', 'porTipo', 'porDia', 'maxDia',
            'sinMapear', 'tablas', 'opciones', 'filters', 'sugerencias'
        ));
    }

    /**
     * Reglas simples que miran los datos y proponen qué reportes construir.
     * No genera reportes: sólo te orienta sobre cuáles tienen sentido.
     */
    private function sugerenciasDeReportes(array $kpis, $porTipo): array
    {
        $out = [];

        if ($kpis['sin_mapear'] > 0) {
            $out[] = [
                'titulo' => 'Padrón de enrolamiento pendiente',
                'motivo' => "Hay {$kpis['sin_mapear']} marcajes sin empleado asociado. "
                          . 'Conviene resolver el mapeo antes de cualquier reporte de nómina.',
                'nivel'  => 'urgente',
            ];
        }

        $tipos = $porTipo->pluck('etiqueta')->all();
        if (in_array('check_in', $tipos, true) && in_array('check_out', $tipos, true)) {
            $out[] = [
                'titulo' => 'Horas trabajadas por empleado',
                'motivo' => 'El equipo distingue entrada y salida, así que se pueden emparejar '
                          . 'y calcular horas efectivas por jornada.',
                'nivel'  => 'recomendado',
            ];
        }

        if (in_array('undefined', $tipos, true) || in_array('sin_definir', $tipos, true)) {
            $out[] = [
                'titulo' => 'Marcajes sin tipo definido',
                'motivo' => 'Muchos marcajes llegan con punch_type 255. Un reporte de incidencias '
                          . 'ayuda a detectar checadas sueltas (entró sin salir o viceversa).',
                'nivel'  => 'informativo',
            ];
        }

        if ($kpis['sucursales'] > 1) {
            $out[] = [
                'titulo' => 'Comparativo entre sucursales',
                'motivo' => 'Con varias sucursales activas tiene sentido un reporte de asistencia '
                          . 'agregada por sitio.',
                'nivel'  => 'recomendado',
            ];
        }

        return $out;
    }
}