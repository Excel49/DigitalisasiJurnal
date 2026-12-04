<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\JournalRevision;
use App\Models\User;
use App\Support\SignatureValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalService
{
    /**
     * Validasi isian dasar jurnal harian.
     *
     * @param array<string, mixed> $input
     * @return array<string, string|null>
     * @throws ValidationException
     */
    public function validateJournalInput(array $input): array
    {
        $errors = [];

        $tanggal = trim((string) ($input['tanggal'] ?? ''));
        $jamMulai = trim((string) ($input['jam_mulai'] ?? ''));
        $jamSelesai = trim((string) ($input['jam_selesai'] ?? ''));
        $kategori = trim((string) ($input['kategori'] ?? ''));
        $uraian = trim((string) ($input['uraian'] ?? ''));
        $kendalaRaw = trim((string) ($input['kendala'] ?? ''));
        $kendala = $kendalaRaw !== '' ? $kendalaRaw : null;

        if ($tanggal === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $errors['tanggal'] = ['Tanggal kegiatan wajib diisi dengan format yang benar.'];
        }

        if (!in_array($kategori, Journal::ALLOWED_CATEGORIES, true)) {
            $errors['kategori'] = ['Kategori kegiatan tidak valid.'];
        }

        $startMin = $this->timeToMinutes($jamMulai);
        $endMin = $this->timeToMinutes($jamSelesai);

        if ($startMin === null) {
            $errors['jam_mulai'] = ['Format jam mulai tidak valid.'];
        }
        if ($endMin === null) {
            $errors['jam_selesai'] = ['Format jam selesai tidak valid.'];
        }
        if ($startMin !== null && $endMin !== null && $endMin <= $startMin) {
            $errors['jam_selesai'] = ['Jam selesai wajib lebih besar dari jam mulai.'];
        }

        if (mb_strlen($uraian) < 10) {
            $errors['uraian'] = ['Uraian kegiatan wajib diisi minimal 10 karakter.'];
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'tanggal' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'kategori' => $kategori,
            'uraian' => $uraian,
            'kendala' => $kendala,
        ];
    }

    /**
     * Validasi pengesahan Pembimbing Perusahaan (Pemdis).
     *
     * @return array{pemdis_name: string, signature_data: string}
     * @throws ValidationException
     */
    public function validatePemdisApproval(?string $pemdisName, ?string $signatureData): array
    {
        $errors = [];
        $cleanName = trim((string) $pemdisName);

        if (mb_strlen($cleanName) < 2) {
            $errors['pemdis_name'] = ['Nama Pembimbing Perusahaan (Pemdis) wajib diisi.'];
        }

        if (!SignatureValidator::isValid($signatureData)) {
            $errors['signature_data'] = ['Tanda tangan digital Pemdis wajib dibubuhkan dan tidak boleh kosong.'];
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'pemdis_name' => $cleanName,
            'signature_data' => trim((string) $signatureData),
        ];
    }

    /**
     * Membuat jurnal baru yang telah ditandatangani oleh Pemdis.
     *
     * @param array<string, mixed> $payload
     */
    public function createJournal(User $actor, array $payload): Journal
    {
        if (!$actor->isSiswa()) {
            throw new AuthorizationException('Hanya siswa yang dapat membuat jurnal kegiatan harian.');
        }

        $validInput = $this->validateJournalInput($payload);
        $validApproval = $this->validatePemdisApproval(
            $payload['pemdis_name'] ?? null,
            $payload['signature_data'] ?? null
        );

        return Journal::create([
            'user_id' => $actor->id,
            'nomor_induk' => $actor->nomor_induk,
            'nama_siswa' => $actor->nama,
            'kelas' => $actor->kelas,
            'perusahaan' => $actor->perusahaan ?? '-',
            'tanggal' => $validInput['tanggal'],
            'jam_mulai' => $validInput['jam_mulai'],
            'jam_selesai' => $validInput['jam_selesai'],
            'kategori' => $validInput['kategori'],
            'uraian' => $validInput['uraian'],
            'kendala' => $validInput['kendala'],
            'status' => Journal::STATUS_MENUNGGU_GURU,
            'pemdis_name' => $validApproval['pemdis_name'],
            'signature_data' => $validApproval['signature_data'],
            'signed_at' => now(),
            'guru_note' => null,
            'guru_approved_by' => null,
            'guru_approved_at' => null,
            'version' => 1,
            'is_deleted' => false,
            'deleted_at' => null,
            'deleted_reason' => null,
        ]);
    }

    /**
     * Mengedit jurnal berstatus Revisi_Guru milik siswa:
     * - Merekam snapshot versi lama (termasuk TTD lama) ke journal_revisions
     * - Menaikkan version + 1
     * - Menyimpan TTD Pemdis baru dan mengembalikan status ke Menunggu_Guru
     *
     * @param array<string, mixed> $payload
     */
    public function editJournal(User $actor, Journal $journal, array $payload): Journal
    {
        if (!$actor->isSiswa() || $journal->user_id !== $actor->id) {
            throw new AuthorizationException('Akses ditolak: Anda tidak berhak mengedit jurnal milik siswa lain.');
        }

        if ($journal->is_deleted) {
            throw ValidationException::withMessages([
                'journal' => ['Jurnal sudah berada di arsip terhapus dan tidak dapat diedit.'],
            ]);
        }

        if ($journal->status !== Journal::STATUS_REVISI_GURU) {
            throw ValidationException::withMessages([
                'journal' => ['Jurnal terkunci. Hanya jurnal berstatus Revisi Guru yang dapat diedit oleh siswa.'],
            ]);
        }

        $validInput = $this->validateJournalInput($payload);
        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => ['Alasan perbaikan wajib diisi saat mengedit jurnal.'],
            ]);
        }

        $validApproval = $this->validatePemdisApproval(
            $payload['pemdis_name'] ?? null,
            $payload['signature_data'] ?? null
        );

        return DB::transaction(function () use ($journal, $validInput, $validApproval, $reason) {
            JournalRevision::create([
                'journal_id' => $journal->id,
                'user_id' => $journal->user_id,
                'nama_siswa' => $journal->nama_siswa,
                'nomor_induk' => $journal->nomor_induk,
                'version_number' => $journal->version,
                'action_type' => JournalRevision::ACTION_EDIT,
                'snapshot' => $this->buildSnapshot($journal),
                'reason' => $reason,
                'changed_at' => now(),
            ]);

            $journal->update([
                'tanggal' => $validInput['tanggal'],
                'jam_mulai' => $validInput['jam_mulai'],
                'jam_selesai' => $validInput['jam_selesai'],
                'kategori' => $validInput['kategori'],
                'uraian' => $validInput['uraian'],
                'kendala' => $validInput['kendala'],
                'status' => Journal::STATUS_MENUNGGU_GURU,
                'pemdis_name' => $validApproval['pemdis_name'],
                'signature_data' => $validApproval['signature_data'],
                'signed_at' => now(),
                'guru_note' => null,
                'guru_approved_by' => null,
                'guru_approved_at' => null,
                'version' => $journal->version + 1,
            ]);

            return $journal->fresh();
        });
    }

    /**
     * Soft-delete jurnal berstatus Revisi_Guru (Zero Permanent Delete).
     */
    public function softDeleteJournal(User $actor, Journal $journal, string $reason): Journal
    {
        if (!$actor->isSiswa() || $journal->user_id !== $actor->id) {
            throw new AuthorizationException('Akses ditolak: Anda tidak berhak menghapus jurnal milik siswa lain.');
        }

        if ($journal->is_deleted) {
            throw ValidationException::withMessages([
                'journal' => ['Jurnal ini sudah berada di arsip terhapus.'],
            ]);
        }

        if ($journal->status !== Journal::STATUS_REVISI_GURU) {
            throw ValidationException::withMessages([
                'journal' => ['Jurnal terkunci. Hanya jurnal berstatus Revisi Guru yang dapat dihapus oleh siswa.'],
            ]);
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => ['Alasan penghapusan wajib diisi.'],
            ]);
        }

        return DB::transaction(function () use ($journal, $cleanReason) {
            JournalRevision::create([
                'journal_id' => $journal->id,
                'user_id' => $journal->user_id,
                'nama_siswa' => $journal->nama_siswa,
                'nomor_induk' => $journal->nomor_induk,
                'version_number' => $journal->version,
                'action_type' => JournalRevision::ACTION_SOFT_DELETE,
                'snapshot' => $this->buildSnapshot($journal),
                'reason' => $cleanReason,
                'changed_at' => now(),
            ]);

            $journal->update([
                'is_deleted' => true,
                'deleted_at' => now(),
                'deleted_reason' => $cleanReason,
            ]);

            return $journal->fresh();
        });
    }

    /**
     * Persetujuan final oleh Guru Pembimbing.
     */
    public function approveJournal(User $actor, Journal $journal, ?string $guruNote = null): Journal
    {
        if (!$actor->isGuru()) {
            throw new AuthorizationException('Hanya Guru Pembimbing yang dapat menyetujui jurnal.');
        }

        if ($journal->is_deleted || $journal->status !== Journal::STATUS_MENUNGGU_GURU) {
            throw ValidationException::withMessages([
                'journal' => ['Hanya jurnal aktif berstatus Menunggu Guru yang dapat disetujui final.'],
            ]);
        }

        $cleanNote = trim((string) $guruNote);

        $journal->update([
            'status' => Journal::STATUS_DISETUJUI_FINAL,
            'guru_note' => $cleanNote !== '' ? $cleanNote : null,
            'guru_approved_by' => $actor->nama,
            'guru_approved_at' => now(),
        ]);

        return $journal->fresh();
    }

    /**
     * Permintaan revisi oleh Guru Pembimbing.
     */
    public function requestRevision(User $actor, Journal $journal, string $guruNote): Journal
    {
        if (!$actor->isGuru()) {
            throw new AuthorizationException('Hanya Guru Pembimbing yang dapat meminta revisi jurnal.');
        }

        if ($journal->is_deleted || $journal->status !== Journal::STATUS_MENUNGGU_GURU) {
            throw ValidationException::withMessages([
                'journal' => ['Hanya jurnal aktif berstatus Menunggu Guru yang dapat diminta revisi.'],
            ]);
        }

        $cleanNote = trim($guruNote);
        if ($cleanNote === '') {
            throw ValidationException::withMessages([
                'guru_note' => ['Catatan / alasan revisi wajib diisi oleh Guru Pembimbing.'],
            ]);
        }

        $journal->update([
            'status' => Journal::STATUS_REVISI_GURU,
            'guru_note' => $cleanNote,
            'guru_approved_by' => null,
            'guru_approved_at' => null,
        ]);

        return $journal->fresh();
    }

    /**
     * Mengambil daftar jurnal aktif dengan proteksi RBAC & Anti-IDOR.
     *
     * @param array<string, mixed> $filters
     * @return Collection<int, Journal>
     */
    public function getActiveJournals(User $actor, array $filters = []): Collection
    {
        $query = Journal::query()->active();

        if ($actor->isSiswa()) {
            if (isset($filters['user_id']) && (int) $filters['user_id'] !== $actor->id) {
                throw new AuthorizationException('Akses ditolak: Siswa tidak dapat melihat jurnal milik siswa lain.');
            }
            $query->where('user_id', $actor->id);
        } elseif (!empty($filters['user_id']) && $filters['user_id'] !== 'ALL') {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (!empty($filters['status']) && $filters['status'] !== 'ALL') {
            $query->where('status', (string) $filters['status']);
        }

        if (!empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_siswa', 'like', $like)
                        ->orWhere('nomor_induk', 'like', $like)
                        ->orWhere('uraian', 'like', $like)
                        ->orWhere('kategori', 'like', $like)
                        ->orWhere('perusahaan', 'like', $like);
                });
            }
        }

        return $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Mengambil log riwayat revisi dengan proteksi RBAC & Anti-IDOR.
     *
     * @return Collection<int, JournalRevision>
     */
    public function getRevisions(User $actor, ?int $targetUserId = null): Collection
    {
        if ($actor->isGuru()) {
            throw new AuthorizationException('Akses ditolak: Guru Pembimbing tidak diizinkan mengakses log riwayat revisi.');
        }

        $query = JournalRevision::query();

        if ($actor->isSiswa()) {
            if ($targetUserId !== null && $targetUserId !== $actor->id) {
                throw new AuthorizationException('Akses ditolak: Siswa tidak dapat melihat riwayat revisi milik siswa lain.');
            }
            $query->where('user_id', $actor->id);
        } elseif ($targetUserId !== null) {
            $query->where('user_id', $targetUserId);
        }

        return $query
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Mengambil arsip jurnal terhapus (soft-delete) dengan proteksi RBAC & Anti-IDOR.
     *
     * @return Collection<int, Journal>
     */
    public function getDeletedJournals(User $actor, ?int $targetUserId = null): Collection
    {
        if ($actor->isGuru()) {
            throw new AuthorizationException('Akses ditolak: Guru Pembimbing tidak diizinkan mengakses arsip jurnal terhapus.');
        }

        $query = Journal::query()->archivedDeleted();

        if ($actor->isSiswa()) {
            if ($targetUserId !== null && $targetUserId !== $actor->id) {
                throw new AuthorizationException('Akses ditolak: Siswa tidak dapat melihat arsip terhapus milik siswa lain.');
            }
            $query->where('user_id', $actor->id);
        } elseif ($targetUserId !== null) {
            $query->where('user_id', $targetUserId);
        }

        return $query
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(Journal $journal): array
    {
        return [
            'tanggal' => $journal->tanggal->format('Y-m-d'),
            'jam_mulai' => $journal->jam_mulai,
            'jam_selesai' => $journal->jam_selesai,
            'kategori' => $journal->kategori,
            'uraian' => $journal->uraian,
            'kendala' => $journal->kendala,
            'pemdis_name' => $journal->pemdis_name,
            'signature_data' => $journal->signature_data,
            'status' => $journal->status,
        ];
    }

    private function timeToMinutes(string $timeStr): ?int
    {
        if (preg_match('/^(\d{2}):(\d{2})$/', $timeStr, $m) !== 1) {
            return null;
        }
        $h = (int) $m[1];
        $min = (int) $m[2];
        if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
            return null;
        }

        return ($h * 60) + $min;
    }
}
