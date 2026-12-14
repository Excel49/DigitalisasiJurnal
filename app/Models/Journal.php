<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Journal extends Model
{
    public const STATUS_DRAFT = 'Draft';
    public const STATUS_MENUNGGU_GURU = 'Menunggu_Guru';
    public const STATUS_DISETUJUI_FINAL = 'Disetujui_Final';
    public const STATUS_REVISI_GURU = 'Revisi_Guru';

    public const ALLOWED_CATEGORIES = [
        'Praktik Industri / PKL',
        'Pemeliharaan Perangkat',
        'Pengembangan Sistem',
        'Perawatan & Perbaikan Mesin / Otomotif',
        'Produksi, Perakitan & Kelistrikan',
        'Administrasi & Dokumentasi',
        'Keselamatan Kerja (K3) & Persiapan Alat',
        'Lainnya',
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

    public function activities(): HasMany
    {
        return $this->hasMany(JournalActivity::class)->orderBy('urutan');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(JournalRevision::class);
    }

    /**
     * Mengambil daftar kegiatan yang sesuai dengan versi aktif jurnal saat ini.
     *
     * @return Collection<int, JournalActivity>
     */
    public function getCurrentActivitiesAttribute(): Collection
    {
        if ($this->relationLoaded('activities')) {
            return $this->activities
                ->where('journal_version', $this->version)
                ->sortBy('urutan')
                ->values();
        }

        return $this->activities()
            ->where('journal_version', $this->version)
            ->orderBy('urutan')
            ->get();
    }

    public function getTotalPhotosCountAttribute(): int
    {
        return $this->current_activities->sum(fn (JournalActivity $act) => count($act->all_photo_paths));
    }

    public function getFormattedHariTanggalAttribute(): string
    {
        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $d = $this->tanggal;
        $dayName = $days[(int) $d->dayOfWeek] ?? '';
        $monthName = $months[(int) $d->month] ?? '';

        return "{$dayName}, {$d->format('d')} {$monthName} {$d->format('Y')}";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_deleted', false);
    }

    public function scopeArchivedDeleted(Builder $query): Builder
    {
        return $query->where('is_deleted', true);
    }

    public function isDraft(): bool
    {
        return !$this->is_deleted && $this->status === self::STATUS_DRAFT;
    }

    public function isEditableBySiswa(): bool
    {
        return !$this->is_deleted && in_array($this->status, [self::STATUS_REVISI_GURU, self::STATUS_DRAFT], true);
    }

    public static function resolveSignatureUrl(?string $rawSignature): string
    {
        $sig = trim((string) $rawSignature);
        if ($sig === '') {
            return '';
        }

        if (str_starts_with($sig, 'data:image/')) {
            return $sig;
        }

        return route('media.signature', ['path' => $sig], false);
    }

    public function getSignatureUrlAttribute(): string
    {
        return self::resolveSignatureUrl($this->signature_data);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft (Belum Dikirim)',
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
