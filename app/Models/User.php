<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SISWA = 'SISWA';
    public const ROLE_GURU = 'GURU';
    public const ROLE_ADMIN = 'ADMIN';

    protected $fillable = [
        'kode_user',
        'nomor_induk',
        'nama',
        'email',
        'no_telepon',
        'password',
        'role',
        'is_active',
        'guru_pembimbing_id',
        'kelas',
        'perusahaan',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    public function journalRevisions(): HasMany
    {
        return $this->hasMany(JournalRevision::class);
    }

    public function guruPembimbing(): BelongsTo
    {
        return $this->belongsTo(self::class, 'guru_pembimbing_id');
    }

    public function siswaBimbingan(): HasMany
    {
        return $this->hasMany(self::class, 'guru_pembimbing_id')
            ->where('role', self::ROLE_SISWA);
    }

    public function isSiswa(): bool
    {
        return $this->role === self::ROLE_SISWA;
    }

    public function isGuru(): bool
    {
        return $this->role === self::ROLE_GURU;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SISWA => 'Siswa PKL',
            self::ROLE_GURU => 'Guru Pembimbing',
            self::ROLE_ADMIN => 'Administrator',
            default => $this->role,
        };
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->nama)) ?: [];
        $letters = '';
        foreach (array_slice($words, 0, 2) as $word) {
            if ($word !== '') {
                $letters .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return $letters !== '' ? $letters : 'U';
    }

    public function profilePhotoUrl(): ?string
    {
        if (!$this->profile_photo_path) {
            return null;
        }

        if (str_starts_with($this->profile_photo_path, 'data:image/')) {
            return $this->profile_photo_path;
        }

        return route('media.profile-photo', [
            'user' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }
}
