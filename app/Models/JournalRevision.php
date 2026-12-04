<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class JournalRevision extends Model
{
    public const ACTION_EDIT = 'EDIT';
    public const ACTION_SOFT_DELETE = 'SOFT_DELETE';

    protected $fillable = [
        'journal_id',
        'user_id',
        'nama_siswa',
        'nomor_induk',
        'version_number',
        'action_type',
        'snapshot',
        'reason',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'version_number' => 'integer',
            'changed_at' => 'datetime',
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function delete(): ?bool
    {
        throw new LogicException('Log audit riwayat revisi bersifat immutable dan tidak boleh dihapus.');
    }
}
