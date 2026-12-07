<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class JournalActivity extends Model
{
    protected $fillable = [
        'journal_id',
        'journal_version',
        'urutan',
        'kategori',
        'jam_mulai',
        'jam_selesai',
        'uraian',
        'kendala',
        'photo_path',
        'photo_paths',
    ];

    protected function casts(): array
    {
        return [
            'journal_version' => 'integer',
            'urutan' => 'integer',
            'photo_paths' => 'array',
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /**
     * Mengembalikan seluruh daftar path foto pada kegiatan ini (mendukung multi-foto & data lama 1 foto).
     *
     * @return array<int, string>
     */
    public function getAllPhotoPathsAttribute(): array
    {
        $paths = $this->photo_paths;
        if (is_array($paths) && count($paths) > 0) {
            return array_values(array_filter($paths, fn ($p) => is_string($p) && trim($p) !== ''));
        }

        if (is_string($this->photo_path) && trim($this->photo_path) !== '') {
            return [$this->photo_path];
        }

        return [];
    }

    /**
     * Mengembalikan daftar objek foto siap pakai (url tampilan & url download) untuk Blade.
     *
     * @return array<int, array{path: string, url: string, download_url: string, filename: string, is_data_uri: bool}>
     */
    public function getPhotoItemsAttribute(): array
    {
        $items = [];
        foreach ($this->all_photo_paths as $idx => $path) {
            $num = $idx + 1;
            $isDataUri = str_starts_with($path, 'data:image/');

            if ($isDataUri) {
                $ext = str_starts_with($path, 'data:image/svg') ? 'svg' : 'png';
                $filename = "kegiatan-{$this->urutan}-foto-{$num}.{$ext}";
                $url = $path;
                $downloadUrl = $path;
            } else {
                $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
                $filename = "kegiatan-{$this->urutan}-foto-{$num}.{$ext}";
                $url = route('media.activity-photo', ['path' => $path]);
                $downloadUrl = route('media.activity-photo', ['path' => $path, 'download' => 1]);
            }

            $items[] = [
                'path' => $path,
                'url' => $url,
                'download_url' => $downloadUrl,
                'filename' => $filename,
                'is_data_uri' => $isDataUri,
            ];
        }

        return $items;
    }

    public function getPhotoUrlAttribute(): string
    {
        $first = $this->all_photo_paths[0] ?? $this->photo_path;

        if (str_starts_with((string) $first, 'data:image/')) {
            return (string) $first;
        }

        return route('media.activity-photo', ['path' => $first]);
    }

    public function delete(): ?bool
    {
        throw new LogicException('Penghapusan permanen item kegiatan dilarang (Zero Permanent Delete).');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Penghapusan permanen item kegiatan dilarang (Zero Permanent Delete).');
    }
}
