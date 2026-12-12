<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'tanggal',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_distance_meters',
        'check_in_selfie_path',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_distance_meters',
        'check_out_selfie_path',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'check_in_distance_meters' => 'integer',
            'check_out_distance_meters' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasCheckedIn(): bool
    {
        return $this->check_in_at !== null;
    }

    public function hasCheckedOut(): bool
    {
        return $this->check_out_at !== null;
    }

    public function getCheckInSelfieUrlAttribute(): string
    {
        if (!$this->check_in_selfie_path) {
            return '';
        }

        return route('media.attendance-selfie', ['path' => $this->check_in_selfie_path], false);
    }

    public function getCheckOutSelfieUrlAttribute(): string
    {
        if (!$this->check_out_selfie_path) {
            return '';
        }

        return route('media.attendance-selfie', ['path' => $this->check_out_selfie_path], false);
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->hasCheckedIn() && $this->hasCheckedOut()) {
            return 'Hadir Lengkap (Masuk & Pulang)';
        }

        if ($this->hasCheckedIn()) {
            return 'Sudah Absen Masuk';
        }

        return 'Belum Absen';
    }
}
