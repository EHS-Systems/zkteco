<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    protected $fillable = [
        'device_id', 'employee_id', 'biometric_id',
        'punched_at', 'verify_state', 'punch_type',
    ];

    protected $casts = [
        'punched_at'   => 'datetime',
        'verify_state' => 'integer',
        'punch_type'   => 'integer',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Etiqueta legible del tipo de marcaje según config/zkteco.php */
    public function getPunchTypeLabelAttribute(): string
    {
        $map = config('zkteco.punch_types', []);
        return $map[$this->punch_type] ?? 'undefined';
    }
}
