{{--
    Panel de exploración biométrica
    Vista autocontenida: no depende de layouts.app ni de Tailwind/Bootstrap.
    Cuando tengas tu layout, puedes migrarla a @extends('layouts.app') y mover
    el <style> a tu hoja de estilos.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel biométrico · Exploración de datos</title>
    <style>
        :root {
            --bg: #f4f5f7; --card: #ffffff; --ink: #1f2937; --muted: #6b7280;
            --line: #e5e7eb; --accent: #2563eb; --accent-soft: #eff6ff;
            --ok: #059669; --warn: #d97706; --danger: #dc2626;
            --mono: ui-monospace, SFMono-Regular, "SF Mono", Menlo, monospace;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; background: var(--bg); color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 14px; line-height: 1.5;
        }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 24px 20px 60px; }
        h1 { font-size: 22px; margin: 0 0 2px; }
        h2 { font-size: 15px; margin: 0 0 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        .sub { color: var(--muted); margin: 0 0 24px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 18px; margin-bottom: 20px; }
        .grid { display: grid; gap: 16px; }
        .kpis { grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
        .cols-2 { grid-template-columns: 1fr 1fr; }
        @media (max-width: 820px) { .cols-2 { grid-template-columns: 1fr; } }
        .kpi { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
        .kpi .n { font-size: 26px; font-weight: 700; }
        .kpi .l { color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
        .kpi.alert .n { color: var(--danger); }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--line); }
        th { color: var(--muted); font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; }
        tbody tr:hover { background: var(--accent-soft); }
        .mono { font-family: var(--mono); font-size: 12px; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .pill.in { background: #dcfce7; color: #166534; }
        .pill.out { background: #fee2e2; color: #991b1b; }
        .pill.other { background: #e5e7eb; color: #374151; }
        .pill.none { background: #fef3c7; color: #92400e; }
        form.filtros { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
        .field { display: flex; flex-direction: column; gap: 4px; }
        .field label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
        select, input[type=date] { padding: 7px 9px; border: 1px solid var(--line); border-radius: 8px; font-size: 13px; background: #fff; min-width: 150px; }
        .btn { padding: 8px 16px; border-radius: 8px; border: 1px solid var(--accent); background: var(--accent); color: #fff; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn.ghost { background: #fff; color: var(--accent); }
        .bars { display: flex; align-items: flex-end; gap: 6px; height: 120px; padding-top: 8px; }
        .bar { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px; height: 100%; }
        .bar .fill { width: 100%; background: var(--accent); border-radius: 4px 4px 0 0; min-height: 2px; }
        .bar .cap { font-size: 10px; color: var(--muted); }
        .bar .val { font-size: 11px; font-weight: 600; }
        .sug { border-left: 3px solid var(--line); padding: 8px 0 8px 12px; margin-bottom: 10px; }
        .sug.urgente { border-color: var(--danger); }
        .sug.recomendado { border-color: var(--accent); }
        .sug.informativo { border-color: var(--warn); }
        .sug .t { font-weight: 600; }
        .sug .m { color: var(--muted); font-size: 13px; }
        details { border: 1px solid var(--line); border-radius: 10px; margin-bottom: 12px; background: #fff; }
        details summary { cursor: pointer; padding: 12px 16px; font-weight: 600; list-style: none; display: flex; justify-content: space-between; }
        details summary::-webkit-details-marker { display: none; }
        details[open] summary { border-bottom: 1px solid var(--line); }
        details .body { padding: 4px 8px 8px; overflow-x: auto; }
        .count-badge { color: var(--muted); font-weight: 400; }
        .pager { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; color: var(--muted); font-size: 13px; }
        .empty { color: var(--muted); padding: 18px; text-align: center; }
    </style>
</head>
<body>
<div class="wrap">

    <h1>Panel biométrico</h1>
    <p class="sub">Todo lo que los checadores han dejado en la base de datos. Explora, filtra y decide qué reportes construir.</p>

    {{-- ============================ FILTROS ============================ --}}
    <div class="card">
        <form class="filtros" method="GET" action="{{ route('biometrico.dashboard') }}">
            <div class="field">
                <label>Sucursal</label>
                <select name="site_id">
                    <option value="">Todas</option>
                    @foreach ($opciones['sites'] as $s)
                        <option value="{{ $s->id }}" @selected($filters['site_id'] == $s->id)>{{ $s->name }} ({{ $s->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Dispositivo</label>
                <select name="device_id">
                    <option value="">Todos</option>
                    @foreach ($opciones['devices'] as $d)
                        <option value="{{ $d->id }}" @selected($filters['device_id'] == $d->id)>{{ $d->name ?? $d->code }} · {{ $d->site?->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Empleado</label>
                <select name="employee_id">
                    <option value="">Todos</option>
                    @foreach ($opciones['employees'] as $e)
                        <option value="{{ $e->id }}" @selected($filters['employee_id'] == $e->id)>{{ $e->full_name }} (#{{ $e->employee_number }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Tipo de marcaje</label>
                <select name="punch_type">
                    <option value="">Todos</option>
                    @foreach ($opciones['punch_types'] as $code => $label)
                        <option value="{{ $code }}" @selected((string) $filters['punch_type'] === (string) $code)>{{ $label }} ({{ $code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Desde</label>
                <input type="date" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="field">
                <label>Hasta</label>
                <input type="date" name="to" value="{{ $filters['to'] }}">
            </div>
            <button class="btn" type="submit">Aplicar</button>
            <a class="btn ghost" href="{{ route('biometrico.dashboard') }}">Limpiar</a>
        </form>
    </div>

    {{-- ============================== KPIs ============================= --}}
    <div class="grid kpis">
        <div class="kpi"><div class="n">{{ number_format($kpis['total_marcajes']) }}</div><div class="l">Marcajes totales</div></div>
        <div class="kpi"><div class="n">{{ number_format($kpis['marcajes_hoy']) }}</div><div class="l">Marcajes hoy</div></div>
        <div class="kpi {{ $kpis['sin_mapear'] > 0 ? 'alert' : '' }}"><div class="n">{{ number_format($kpis['sin_mapear']) }}</div><div class="l">Sin empleado</div></div>
        <div class="kpi"><div class="n">{{ number_format($kpis['empleados']) }}</div><div class="l">Empleados activos</div></div>
        <div class="kpi"><div class="n">{{ $kpis['sucursales'] }}</div><div class="l">Sucursales</div></div>
        <div class="kpi"><div class="n">{{ $kpis['dispositivos'] }}</div><div class="l">Dispositivos</div></div>
    </div>
    <p class="sub" style="margin-top:-4px">
        Rango de datos:
        <strong>{{ $kpis['primer_marcaje'] ? \Illuminate\Support\Carbon::parse($kpis['primer_marcaje'])->format('d/m/Y') : '—' }}</strong>
        a
        <strong>{{ $kpis['ultimo_marcaje'] ? \Illuminate\Support\Carbon::parse($kpis['ultimo_marcaje'])->format('d/m/Y') : '—' }}</strong>.
        Con los filtros actuales coinciden <strong>{{ number_format($kpis['coincidencias']) }}</strong> marcajes.
    </p>

    {{-- ================ SUGERENCIAS + DISTRIBUCIÓN POR TIPO =========== --}}
    <div class="grid cols-2">
        <div class="card">
            <h2>Reportes que valdría la pena generar</h2>
            @forelse ($sugerencias as $s)
                <div class="sug {{ $s['nivel'] }}">
                    <div class="t">{{ $s['titulo'] }}</div>
                    <div class="m">{{ $s['motivo'] }}</div>
                </div>
            @empty
                <p class="empty">Aún no hay señales suficientes en los datos para sugerir reportes.</p>
            @endforelse
        </div>

        <div class="card">
            <h2>Distribución por tipo de marcaje</h2>
            @forelse ($porTipo as $t)
                <div style="display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid var(--line)">
                    <span>{{ $t->etiqueta }} <span class="mono count-badge">({{ $t->punch_type }})</span></span>
                    <strong>{{ number_format($t->total) }}</strong>
                </div>
            @empty
                <p class="empty">Sin marcajes en el filtro actual.</p>
            @endforelse
        </div>
    </div>

    {{-- ==================== MARCAJES POR DÍA (14d) ==================== --}}
    <div class="card">
        <h2>Marcajes por día · últimos 14 días</h2>
        @if ($porDia->isEmpty())
            <p class="empty">Sin actividad en el periodo.</p>
        @else
            <div class="bars">
                @foreach ($porDia as $dia)
                    <div class="bar" title="{{ $dia->dia }}: {{ $dia->total }}">
                        <span class="val">{{ $dia->total }}</span>
                        <div class="fill" style="height: {{ max(2, (int) round($dia->total / $maxDia * 100)) }}%"></div>
                        <span class="cap">{{ \Illuminate\Support\Carbon::parse($dia->dia)->format('d/m') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ==================== TABLA PRINCIPAL DE MARCAJES =============== --}}
    <div class="card">
        <h2>Marcajes <span class="count-badge">({{ number_format($logs->total()) }} en total con el filtro)</span></h2>
        @if ($logs->isEmpty())
            <p class="empty">No hay marcajes que coincidan con los filtros.</p>
        @else
            <div style="overflow-x:auto">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha / hora</th>
                            <th>Sucursal</th>
                            <th>Dispositivo</th>
                            <th>ID biométrico</th>
                            <th>Empleado</th>
                            <th>Tipo</th>
                            <th>Verificación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php
                                $tipo = $log->punch_type_label;
                                $clase = str_contains($tipo, 'in') ? 'in' : (str_contains($tipo, 'out') ? 'out' : 'other');
                            @endphp
                            <tr>
                                <td class="mono">{{ $log->punched_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $log->device?->site?->name ?? '—' }}</td>
                                <td>{{ $log->device?->name ?? $log->device?->code ?? '—' }}</td>
                                <td class="mono">{{ $log->biometric_id }}</td>
                                <td>
                                    @if ($log->employee)
                                        {{ $log->employee->full_name }}
                                    @else
                                        <span class="pill none">sin mapear</span>
                                    @endif
                                </td>
                                <td><span class="pill {{ $clase }}">{{ $tipo }}</span></td>
                                <td>{{ $log->verify_state_label }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Paginación mínima sin dependencias de estilos --}}
            <div class="pager">
                <span>Página {{ $logs->currentPage() }} de {{ $logs->lastPage() }}</span>
                <span>
                    @if ($logs->previousPageUrl())
                        <a class="btn ghost" href="{{ $logs->previousPageUrl() }}">← Anterior</a>
                    @endif
                    @if ($logs->nextPageUrl())
                        <a class="btn" href="{{ $logs->nextPageUrl() }}">Siguiente →</a>
                    @endif
                </span>
            </div>
        @endif
    </div>

    {{-- ============ IDs BIOMÉTRICOS SIN EMPLEADO (accionable) ========= --}}
    <div class="card">
        <h2>IDs biométricos sin empleado asignado <span class="count-badge">(hay que enrolarlos)</span></h2>
        @if ($sinMapear->isEmpty())
            <p class="empty">Todos los marcajes están ligados a un empleado. 🎉</p>
        @else
            <div style="overflow-x:auto">
                <table>
                    <thead>
                        <tr><th>Sucursal</th><th>Dispositivo</th><th>ID en el equipo</th><th>Marcajes</th><th>Último visto</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($sinMapear as $row)
                            <tr>
                                <td>{{ $row->device?->site?->name ?? '—' }}</td>
                                <td>{{ $row->device?->name ?? $row->device?->code ?? '—' }}</td>
                                <td class="mono">{{ $row->biometric_id }}</td>
                                <td>{{ number_format($row->total) }}</td>
                                <td class="mono">{{ \Illuminate\Support\Carbon::parse($row->ultimo)->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ============ CONTENIDO CRUDO DEL RESTO DE TABLAS =============== --}}
    <h2 style="margin-top:32px">Contenido crudo de las demás tablas</h2>

    <details>
        <summary>Sucursales <span class="count-badge">{{ $tablas['sites']->count() }} registros</span></summary>
        <div class="body">
            <table>
                <thead><tr><th>ID</th><th>Código</th><th>Nombre</th><th>Dispositivos</th><th>Empleados</th><th>Activa</th></tr></thead>
                <tbody>
                    @foreach ($tablas['sites'] as $s)
                        <tr>
                            <td class="mono">{{ $s->id }}</td><td class="mono">{{ $s->code }}</td><td>{{ $s->name }}</td>
                            <td>{{ $s->devices_count }}</td><td>{{ $s->employees_count }}</td>
                            <td>{{ $s->is_active ? 'Sí' : 'No' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    <details>
        <summary>Dispositivos <span class="count-badge">{{ $tablas['devices']->count() }} registros</span></summary>
        <div class="body">
            <table>
                <thead><tr><th>ID</th><th>Código</th><th>Nombre</th><th>Sucursal</th><th>IP</th><th>Puerto</th><th>Serie</th><th>Últ. sync</th></tr></thead>
                <tbody>
                    @foreach ($tablas['devices'] as $d)
                        <tr>
                            <td class="mono">{{ $d->id }}</td><td class="mono">{{ $d->code }}</td><td>{{ $d->name }}</td>
                            <td>{{ $d->site?->name }}</td><td class="mono">{{ $d->ip }}</td><td class="mono">{{ $d->port }}</td>
                            <td class="mono">{{ $d->serial_number ?? '—' }}</td>
                            <td class="mono">{{ $d->last_synced_at ? \Illuminate\Support\Carbon::parse($d->last_synced_at)->format('d/m H:i') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    <details>
        <summary>Empleados <span class="count-badge">{{ $tablas['employees']->count() }} (máx. 50 recientes)</span></summary>
        <div class="body">
            <table>
                <thead><tr><th>ID</th><th># Nómina</th><th>Nombre</th><th>Sucursal</th><th>Activo</th></tr></thead>
                <tbody>
                    @foreach ($tablas['employees'] as $e)
                        <tr>
                            <td class="mono">{{ $e->id }}</td><td class="mono">{{ $e->employee_number }}</td>
                            <td>{{ $e->full_name }}</td><td>{{ $e->site?->name ?? '—' }}</td>
                            <td>{{ $e->is_active ? 'Sí' : 'No' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    <details>
        <summary>Enrolamientos biométricos <span class="count-badge">{{ $tablas['biometric_enrollments']->count() }} registros</span></summary>
        <div class="body">
            <table>
                <thead><tr><th>ID</th><th>Sucursal</th><th>Dispositivo</th><th>ID en equipo</th><th>Empleado</th></tr></thead>
                <tbody>
                    @foreach ($tablas['biometric_enrollments'] as $en)
                        <tr>
                            <td class="mono">{{ $en->id }}</td>
                            <td>{{ $en->device?->site?->name ?? '—' }}</td>
                            <td>{{ $en->device?->name ?? $en->device?->code ?? '—' }}</td>
                            <td class="mono">{{ $en->biometric_id }}</td>
                            <td>{{ $en->employee?->full_name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

</div>
</body>
</html>