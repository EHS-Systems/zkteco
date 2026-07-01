<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marcaje crudo descargado del checador.
 *
 * NOTA: este archivo AMPLÍA el AttendanceLog que ya tienes. Si ya definiste
 * las relaciones device()/employee(), sólo agrega los scopes y accessors
 * (todo lo que está debajo del bloque de relaciones). No dupliques métodos.
 */
class AttendanceLog extends Model
{
    protected $fillable = [
        'device_id',
        'employee_id',
        'biometric_id',
        'punched_at',
        'verify_state',
        'punch_type',
    ];

    protected $casts = [
        'punched_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes de filtrado (los usa el panel)
    |--------------------------------------------------------------------------
    */

    /** Filtra por sucursal atravesando el dispositivo (attendance_logs no tiene site_id). */
    public function scopeForSite(Builder $query, $siteId): Builder
    {
        return $query->when($siteId, fn (Builder $q) =>
            $q->whereHas('device', fn (Builder $d) => $d->where('site_id', $siteId))
        );
    }

    public function scopeForDevice(Builder $query, $deviceId): Builder
    {
        return $query->when($deviceId, fn (Builder $q) => $q->where('device_id', $deviceId));
    }

    public function scopeForEmployee(Builder $query, $employeeId): Builder
    {
        return $query->when($employeeId, fn (Builder $q) => $q->where('employee_id', $employeeId));
    }

    public function scopeOfPunchType(Builder $query, $type): Builder
    {
        // Se admite el 0 como filtro válido (check_in), por eso el chequeo es "!== null".
        return $query->when($type !== null && $type !== '', fn (Builder $q) => $q->where('punch_type', $type));
    }

    public function scopeBetweenDates(Builder $query, $from, $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('punched_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('punched_at', '<=', $to));
    }

    /** Marcajes cuyo biometric_id aún no está ligado a ningún empleado. */
    public function scopeUnmapped(Builder $query): Builder
    {
        return $query->whereNull('employee_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors de presentación
    |--------------------------------------------------------------------------
    */

    /** Traduce el código numérico de punch_type a texto usando config/zkteco.php. */
    public function getPunchTypeLabelAttribute(): string
    {
        $map = config('zkteco.punch_types', [
            0 => 'check_in', 1 => 'check_out', 2 => 'break_out',
            3 => 'break_in', 4 => 'overtime_in', 5 => 'overtime_out', 255 => 'undefined',
        ]);

        return $map[$this->punch_type] ?? 'sin_definir';
    }

    /** Traduce el método de verificación (huella, tarjeta, etc.). */
    public function getVerifyStateLabelAttribute(): string
    {
        return [
            0 => 'contraseña',
            1 => 'huella',
            2 => 'tarjeta',
            4 => 'tarjeta',
            15 => 'rostro',
        ][$this->verify_state] ?? 'desconocido';
    }
}