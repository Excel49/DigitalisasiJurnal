<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Journal extends Model
{
    public const STATUS_MENUNGGU_GURU = 'Menunggu_Guru';
    public const STATUS_DISETUJUI_FINAL = 'Disetujui_Final';
    public const STATUS_REVISI_GURU = 'Revisi_Guru';

    public const ALLOWED_CATEGORIES = [
        'Praktik Industri / PKL',
        'Pemeliharaan Perangkat',
        'Pengembangan Sistem',
        'Administrasi & Dokumentasi',
    ];

    protected $fillable = [
        'user_id',
        'nomor_induk',
        'nama_siswa',
        'kelas',
        'perusahaan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'kategori',
        'uraian',
        'kendala',
        'status',
        'pemdis_name',
        'signature_data',
        'signed_at',
        'guru_note',
        'guru_approved_by',
        'guru_approved_at',
        'version',
        'is_deleted',
        'deleted_at',
        'deleted_reason',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'signed_at' => 'datetime',
            'guru_approved_at' => 'datetime',
            'deleted_at' => 'datetime',
            'is_deleted' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(JournalRevision::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_deleted', false);
    }

    public function scopeArchivedDeleted(Builder $query): Builder
    {
        return $query->where('is_deleted', true);
    }

    public function isEditableBySiswa(): bool
    {
        return !$this->is_deleted && $this->status === self::STATUS_REVISI_GURU;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI_FINAL => 'Disetujui Final',
            self::STATUS_REVISI_GURU => 'Revisi Guru',
            default => 'Menunggu Guru',
        };
    }

    /**
     * Zero Permanent Delete: Tolak penghapusan baris fisik dari tabel journals.
     */
    public function delete(): ?bool
    {
        throw new LogicException('Penghapusan permanen dilarang (Zero Permanent Delete). Gunakan JournalService::softDeleteJournal().');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Penghapusan permanen dilarang (Zero Permanent Delete).');
    }
}
