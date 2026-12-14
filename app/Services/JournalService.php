<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\JournalActivity;
use App\Models\JournalRevision;
use App\Models\User;
use App\Support\SignatureValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JournalService
{
    /**
     * Validasi tanggal dan daftar kegiatan (minimal 1 kegiatan, setiap kegiatan wajib ada foto).
     *
     * @param array<string, mixed> $input
     * @param array<int, string> $allowedExistingPhotos Daftar photo_path lama milik jurnal saat mode edit
     * @return array{tanggal: string, activities: array<int, array<string, mixed>>}
     * @throws ValidationException
     */
    public function validateJournalActivitiesInput(array $input, array $allowedExistingPhotos = [], bool $isDraft = false): array
    {
        $errors = [];

        $tanggal = trim((string) ($input['tanggal'] ?? ''));
        if ($isDraft && $tanggal === '') {
            $tanggal = now()->format('Y-m-d');
        }
        if ($tanggal === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $errors['tanggal'] = ['Tanggal kegiatan wajib diisi dengan format yang benar.'];
        }

        $rawActivities = $input['activities'] ?? null;
        if (!is_array($rawActivities) || count($rawActivities) === 0) {
            throw ValidationException::withMessages(array_merge($errors, [
                'activities' => ['Minimal harus terdapat 1 baris kegiatan harian.'],
            ]));
        }

        $validatedActivities = [];
        $idx = 0;

        foreach (array_values($rawActivities) as $item) {
            $num = $idx + 1;
            if (!is_array($item)) {
                $errors["activities.{$idx}"] = ["Format data kegiatan #{$num} tidak valid."];
                $idx++;
                continue;
            }

            $kategori = trim((string) ($item['kategori'] ?? ''));
            $jamMulai = trim((string) ($item['jam_mulai'] ?? ''));
            $jamSelesai = trim((string) ($item['jam_selesai'] ?? ''));
            $uraian = trim((string) ($item['uraian'] ?? ''));
            $kendalaRaw = trim((string) ($item['kendala'] ?? ''));
            $kendala = $kendalaRaw !== '' ? $kendalaRaw : null;

            if ($isDraft && $kategori === '') {
                $kategori = Journal::ALLOWED_CATEGORIES[0];
            }
            if (!in_array($kategori, Journal::ALLOWED_CATEGORIES, true)) {
                $errors["activities.{$idx}.kategori"] = ["Kategori pada Kegiatan #{$num} tidak valid."];
            }

            if ($isDraft && $jamMulai === '') {
                $jamMulai = '08:00';
            }
            if ($isDraft && $jamSelesai === '') {
                $jamSelesai = '16:00';
            }

            $startMin = $this->timeToMinutes($jamMulai);
            $endMin = $this->timeToMinutes($jamSelesai);

            if ($startMin === null) {
                $errors["activities.{$idx}.jam_mulai"] = ["Format jam mulai pada Kegiatan #{$num} tidak valid."];
            }
            if ($endMin === null) {
                $errors["activities.{$idx}.jam_selesai"] = ["Format jam selesai pada Kegiatan #{$num} tidak valid."];
            }
            if (!$isDraft && $startMin !== null && $endMin !== null && $endMin <= $startMin) {
                $errors["activities.{$idx}.jam_selesai"] = ["Jam selesai pada Kegiatan #{$num} wajib lebih besar dari jam mulai."];
            }

            if (!$isDraft && mb_strlen($uraian) < 10) {
                $errors["activities.{$idx}.uraian"] = ["Uraian pada Kegiatan #{$num} wajib diisi minimal 10 karakter."];
            } elseif ($isDraft && $uraian === '') {
                $errors["activities.{$idx}.uraian"] = ["Tuliskan minimal catatan singkat pada Kegiatan #{$num} sebelum menyimpan draft."];
            }

            // Validasi Foto Dokumentasi (Wajib saat submit final; opsional saat baru simpan Draft)
            $uploadedFiles = [];
            if (isset($item['photos']) && is_array($item['photos'])) {
                foreach ($item['photos'] as $f) {
                    if ($f instanceof UploadedFile) {
                        $uploadedFiles[] = $f;
                    }
                }
            }
            if (isset($item['photo']) && $item['photo'] instanceof UploadedFile) {
                $uploadedFiles[] = $item['photo'];
            }

            $keptExistingPaths = [];
            if (isset($item['existing_photo_paths']) && is_array($item['existing_photo_paths'])) {
                foreach ($item['existing_photo_paths'] as $ep) {
                    $cleanEp = trim((string) $ep);
                    if ($cleanEp !== '' && in_array($cleanEp, $allowedExistingPhotos, true) && !in_array($cleanEp, $keptExistingPaths, true)) {
                        $keptExistingPaths[] = $cleanEp;
                    }
                }
            }
            $singleExisting = trim((string) ($item['existing_photo_path'] ?? ''));
            if ($singleExisting !== '' && in_array($singleExisting, $allowedExistingPhotos, true) && !in_array($singleExisting, $keptExistingPaths, true)) {
                $keptExistingPaths[] = $singleExisting;
            }

            $totalPhotoCandidates = count($keptExistingPaths) + count($uploadedFiles);
            if (!$isDraft && $totalPhotoCandidates === 0) {
                $errors["activities.{$idx}.photo"] = ["Minimal 1 foto dokumentasi pada Kegiatan #{$num} wajib diunggah."];
            } elseif ($totalPhotoCandidates > 10) {
                $errors["activities.{$idx}.photo"] = ["Jumlah foto pada Kegiatan #{$num} maksimal 10 foto."];
            }

            foreach ($uploadedFiles as $fIdx => $uploadedPhoto) {
                $fNum = $fIdx + 1;
                if (!$uploadedPhoto->isValid()) {
                    $errors["activities.{$idx}.photo"] = ["Unggahan foto #{$fNum} pada Kegiatan #{$num} gagal diproses."];
                    break;
                }

                $sizeBytes = $uploadedPhoto->getSize() ?: 0;
                if ($sizeBytes > 5 * 1024 * 1024) {
                    $errors["activities.{$idx}.photo"] = ["Ukuran foto #{$fNum} pada Kegiatan #{$num} maksimal 5 MB."];
                    break;
                }

                $mime = strtolower((string) $uploadedPhoto->getMimeType());
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                if (!in_array($mime, $allowedMimes, true)) {
                    $errors["activities.{$idx}.photo"] = ["Foto #{$fNum} pada Kegiatan #{$num} harus berformat JPG, PNG, atau WEBP."];
                    break;
                }
            }

            $validatedActivities[] = [
                'urutan' => $num,
                'kategori' => $kategori,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'uraian' => $uraian,
                'kendala' => $kendala,
                'uploaded_photos' => $uploadedFiles,
                'existing_photo_paths' => $keptExistingPaths,
            ];

            $idx++;
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'tanggal' => $tanggal,
            'activities' => $validatedActivities,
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
     * Menyimpan atau memperbarui Draft kegiatan harian siswa di server (beserta foto yang sudah dipilih)
     * tanpa perlu TTD Pemdis terlebih dahulu.
     *
     * @param array<string, mixed> $payload
     */
    public function saveDraft(User $actor, array $payload): Journal
    {
        if (!$actor->isSiswa()) {
            throw new AuthorizationException('Hanya siswa yang dapat menyimpan draft kegiatan harian.');
        }

        $targetDraft = null;
        if (!empty($payload['draft_id'])) {
            $candidate = Journal::query()->with('activities')->find((int) $payload['draft_id']);
            if ($candidate && $candidate->user_id === $actor->id && $candidate->isDraft()) {
                $targetDraft = $candidate;
            }
        }

        if (!$targetDraft && !empty($payload['tanggal'])) {
            $targetDraft = Journal::query()
                ->with('activities')
                ->active()
                ->where('user_id', $actor->id)
                ->where('status', Journal::STATUS_DRAFT)
                ->whereDate('tanggal', (string) $payload['tanggal'])
                ->latest('id')
                ->first();
        }

        $allowedExistingPhotos = $targetDraft
            ? $targetDraft->current_activities
                ->flatMap(fn (JournalActivity $act) => $act->all_photo_paths)
                ->unique()
                ->values()
                ->all()
            : [];

        $validated = $this->validateJournalActivitiesInput($payload, $allowedExistingPhotos, true);

        return DB::transaction(function () use ($actor, $validated, $targetDraft, $payload) {
            $storedActivities = $this->storeActivityPhotos($validated['activities']);
            $summary = $this->summarizeActivities($storedActivities);
            $draftPemdis = trim((string) ($payload['pemdis_name'] ?? '')) ?: ($targetDraft?->pemdis_name);

            if ($targetDraft) {
                $nextVersion = $targetDraft->version + 1;
                foreach ($storedActivities as $act) {
                    JournalActivity::create([
                        'journal_id' => $targetDraft->id,
                        'journal_version' => $nextVersion,
                        'urutan' => $act['urutan'],
                        'kategori' => $act['kategori'],
                        'jam_mulai' => $act['jam_mulai'],
                        'jam_selesai' => $act['jam_selesai'],
                        'uraian' => $act['uraian'],
                        'kendala' => $act['kendala'],
                        'photo_path' => $act['photo_path'],
                        'photo_paths' => $act['photo_paths'],
                    ]);
                }

                $targetDraft->update([
                    'tanggal' => $validated['tanggal'],
                    'jam_mulai' => $summary['jam_mulai'],
                    'jam_selesai' => $summary['jam_selesai'],
                    'kategori' => $summary['kategori'],
                    'uraian' => $summary['uraian'],
                    'kendala' => $summary['kendala'],
                    'pemdis_name' => $draftPemdis,
                    'version' => $nextVersion,
                ]);

                return $targetDraft->fresh(['activities']);
            }

            $draft = Journal::create([
                'user_id' => $actor->id,
                'nomor_induk' => $actor->nomor_induk,
                'nama_siswa' => $actor->nama,
                'kelas' => $actor->kelas,
                'perusahaan' => $actor->perusahaan ?? '-',
                'tanggal' => $validated['tanggal'],
                'jam_mulai' => $summary['jam_mulai'],
                'jam_selesai' => $summary['jam_selesai'],
                'kategori' => $summary['kategori'],
                'uraian' => $summary['uraian'],
                'kendala' => $summary['kendala'],
                'status' => Journal::STATUS_DRAFT,
                'pemdis_name' => $draftPemdis,
                'signature_data' => null,
                'signed_at' => null,
                'guru_note' => null,
                'guru_approved_by' => null,
                'guru_approved_at' => null,
                'version' => 1,
                'is_deleted' => false,
                'deleted_at' => null,
                'deleted_reason' => null,
            ]);

            foreach ($storedActivities as $act) {
                JournalActivity::create([
                    'journal_id' => $draft->id,
                    'journal_version' => 1,
                    'urutan' => $act['urutan'],
                    'kategori' => $act['kategori'],
                    'jam_mulai' => $act['jam_mulai'],
                    'jam_selesai' => $act['jam_selesai'],
                    'uraian' => $act['uraian'],
                    'kendala' => $act['kendala'],
                    'photo_path' => $act['photo_path'],
                    'photo_paths' => $act['photo_paths'],
                ]);
            }

            return $draft->load('activities');
        });
    }

    /**
     * Membuat jurnal baru (atau menyelesaikan Draft yang sudah ada) beserta pengesahan TTD Pemdis.
     *
     * @param array<string, mixed> $payload
     */
    public function createJournal(User $actor, array $payload): Journal
    {
        if (!$actor->isSiswa()) {
            throw new AuthorizationException('Hanya siswa yang dapat membuat jurnal kegiatan harian.');
        }

        $targetDraft = null;
        if (!empty($payload['draft_id'])) {
            $candidate = Journal::query()->with('activities')->find((int) $payload['draft_id']);
            if ($candidate && $candidate->user_id === $actor->id && $candidate->isDraft()) {
                $targetDraft = $candidate;
            }
        }

        $allowedExistingPhotos = $targetDraft
            ? $targetDraft->current_activities
                ->flatMap(fn (JournalActivity $act) => $act->all_photo_paths)
                ->unique()
                ->values()
                ->all()
            : [];

        $validated = $this->validateJournalActivitiesInput($payload, $allowedExistingPhotos, false);
        $validApproval = $this->validatePemdisApproval(
            $payload['pemdis_name'] ?? null,
            $payload['signature_data'] ?? null
        );

        return DB::transaction(function () use ($actor, $validated, $validApproval, $targetDraft) {
            $storedActivities = $this->storeActivityPhotos($validated['activities']);
            $summary = $this->summarizeActivities($storedActivities);
            $storedSignature = $this->storeSignatureFile($validApproval['signature_data']);

            if ($targetDraft) {
                $nextVersion = $targetDraft->version + 1;
                foreach ($storedActivities as $act) {
                    JournalActivity::create([
                        'journal_id' => $targetDraft->id,
                        'journal_version' => $nextVersion,
                        'urutan' => $act['urutan'],
                        'kategori' => $act['kategori'],
                        'jam_mulai' => $act['jam_mulai'],
                        'jam_selesai' => $act['jam_selesai'],
                        'uraian' => $act['uraian'],
                        'kendala' => $act['kendala'],
                        'photo_path' => $act['photo_path'],
                        'photo_paths' => $act['photo_paths'],
                    ]);
                }

                $targetDraft->update([
                    'tanggal' => $validated['tanggal'],
                    'jam_mulai' => $summary['jam_mulai'],
                    'jam_selesai' => $summary['jam_selesai'],
                    'kategori' => $summary['kategori'],
                    'uraian' => $summary['uraian'],
                    'kendala' => $summary['kendala'],
                    'status' => Journal::STATUS_MENUNGGU_GURU,
                    'pemdis_name' => $validApproval['pemdis_name'],
                    'signature_data' => $storedSignature,
                    'signed_at' => now(),
                    'version' => $nextVersion,
                ]);

                return $targetDraft->fresh(['activities']);
            }

            $journal = Journal::create([
                'user_id' => $actor->id,
                'nomor_induk' => $actor->nomor_induk,
                'nama_siswa' => $actor->nama,
                'kelas' => $actor->kelas,
                'perusahaan' => $actor->perusahaan ?? '-',
                'tanggal' => $validated['tanggal'],
                'jam_mulai' => $summary['jam_mulai'],
                'jam_selesai' => $summary['jam_selesai'],
                'kategori' => $summary['kategori'],
                'uraian' => $summary['uraian'],
                'kendala' => $summary['kendala'],
                'status' => Journal::STATUS_MENUNGGU_GURU,
                'pemdis_name' => $validApproval['pemdis_name'],
                'signature_data' => $storedSignature,
                'signed_at' => now(),
                'guru_note' => null,
                'guru_approved_by' => null,
                'guru_approved_at' => null,
                'version' => 1,
                'is_deleted' => false,
                'deleted_at' => null,
                'deleted_reason' => null,
            ]);

            foreach ($storedActivities as $act) {
                JournalActivity::create([
                    'journal_id' => $journal->id,
                    'journal_version' => 1,
                    'urutan' => $act['urutan'],
                    'kategori' => $act['kategori'],
                    'jam_mulai' => $act['jam_mulai'],
                    'jam_selesai' => $act['jam_selesai'],
                    'uraian' => $act['uraian'],
                    'kendala' => $act['kendala'],
                    'photo_path' => $act['photo_path'],
                    'photo_paths' => $act['photo_paths'],
                ]);
            }

            return $journal->load('activities');
        });
    }

    /**
     * Mengedit jurnal berstatus Revisi_Guru milik siswa:
     * - Merekam snapshot versi lama (termasuk seluruh kegiatan + foto lama + TTD lama) ke journal_revisions
     * - Menaikkan version + 1
     * - Menyimpan kegiatan versi baru (tanpa menghapus kegiatan/foto lama) & TTD Pemdis baru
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

        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => ['Alasan perbaikan wajib diisi saat mengedit jurnal.'],
            ]);
        }

        $allowedExistingPhotos = $journal->current_activities
            ->flatMap(fn (JournalActivity $act) => $act->all_photo_paths)
            ->unique()
            ->values()
            ->all();

        // Opsi 3: Tanggal asli jurnal tetap dikunci pada hari pelaksanaan awal
        $payload['tanggal'] = $journal->tanggal->format('Y-m-d');
        $validated = $this->validateJournalActivitiesInput($payload, $allowedExistingPhotos, false);

        // Opsi 3: TTD Pemdis awal tetap berlaku tanpa wajib TTD ulang (kecuali siswa sengaja melampirkan TTD baru)
        $rawNewSig = trim((string) ($payload['signature_data'] ?? ''));
        if ($rawNewSig !== '') {
            $validApproval = $this->validatePemdisApproval(
                $payload['pemdis_name'] ?? $journal->pemdis_name,
                $rawNewSig
            );
            $nextPemdisName = $validApproval['pemdis_name'];
            $nextStoredSig = $this->storeSignatureFile($validApproval['signature_data']);
            $nextSignedAt = now();
        } else {
            $nextPemdisName = trim((string) ($payload['pemdis_name'] ?? '')) ?: (string) $journal->pemdis_name;
            $nextStoredSig = (string) $journal->signature_data;
            $nextSignedAt = $journal->signed_at ?? now();
        }

        return DB::transaction(function () use ($journal, $validated, $nextPemdisName, $nextStoredSig, $nextSignedAt, $reason) {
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

            $newVersion = $journal->version + 1;
            $storedActivities = $this->storeActivityPhotos($validated['activities']);
            $summary = $this->summarizeActivities($storedActivities);

            foreach ($storedActivities as $act) {
                JournalActivity::create([
                    'journal_id' => $journal->id,
                    'journal_version' => $newVersion,
                    'urutan' => $act['urutan'],
                    'kategori' => $act['kategori'],
                    'jam_mulai' => $act['jam_mulai'],
                    'jam_selesai' => $act['jam_selesai'],
                    'uraian' => $act['uraian'],
                    'kendala' => $act['kendala'],
                    'photo_path' => $act['photo_path'],
                    'photo_paths' => $act['photo_paths'],
                ]);
            }

            $journal->update([
                'tanggal' => $journal->tanggal->format('Y-m-d'),
                'jam_mulai' => $summary['jam_mulai'],
                'jam_selesai' => $summary['jam_selesai'],
                'kategori' => $summary['kategori'],
                'uraian' => $summary['uraian'],
                'kendala' => $summary['kendala'],
                'status' => Journal::STATUS_MENUNGGU_GURU,
                'pemdis_name' => $nextPemdisName,
                'signature_data' => $nextStoredSig,
                'signed_at' => $nextSignedAt,
                'guru_note' => null,
                'guru_approved_by' => null,
                'guru_approved_at' => null,
                'version' => $newVersion,
            ]);

            return $journal->fresh(['activities']);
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

        if (!in_array($journal->status, [Journal::STATUS_REVISI_GURU, Journal::STATUS_DRAFT], true)) {
            throw ValidationException::withMessages([
                'journal' => ['Jurnal terkunci. Hanya jurnal berstatus Draft atau Revisi Guru yang dapat dihapus oleh siswa.'],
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

            return $journal->fresh(['activities']);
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

        $journal->loadMissing('user');
        if ($journal->user && !$this->isStudentGuidedByGuru($journal->user, $actor)) {
            throw new AuthorizationException('Akses ditolak: Siswa ini berada di bawah bimbingan Guru Pembimbing lain.');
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

        return $journal->fresh(['activities']);
    }

    /**
     * Permintaan revisi oleh Guru Pembimbing.
     */
    public function requestRevision(User $actor, Journal $journal, string $guruNote): Journal
    {
        if (!$actor->isGuru()) {
            throw new AuthorizationException('Hanya Guru Pembimbing yang dapat meminta revisi jurnal.');
        }

        $journal->loadMissing('user');
        if ($journal->user && !$this->isStudentGuidedByGuru($journal->user, $actor)) {
            throw new AuthorizationException('Akses ditolak: Siswa ini berada di bawah bimbingan Guru Pembimbing lain.');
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

        return $journal->fresh(['activities']);
    }

    /**
     * Membangun query dasar jurnal aktif dengan proteksi RBAC & Anti-IDOR.
     *
     * @param array<string, mixed> $filters
     */
    private function buildActiveJournalsQuery(User $actor, array $filters = []): Builder
    {
        $query = Journal::query()->active();

        if ($actor->isSiswa()) {
            if (isset($filters['user_id']) && (int) $filters['user_id'] !== $actor->id) {
                throw new AuthorizationException('Akses ditolak: Siswa tidak dapat melihat jurnal milik siswa lain.');
            }
            $query->where('user_id', $actor->id);
            if (!empty($filters['exclude_drafts'])) {
                $query->where('status', '!=', Journal::STATUS_DRAFT);
            }
        } else {
            // Draft pribadi siswa belum disahkan Pemdis sehingga belum masuk ke antrean Guru maupun audit Admin
            $query->where('status', '!=', Journal::STATUS_DRAFT);

            if ($actor->isGuru()) {
                $query->whereHas('user', function ($uq) use ($actor): void {
                    $uq->where('role', User::ROLE_SISWA)
                        ->where('guru_pembimbing_id', $actor->id);
                });
            }

            if (!empty($filters['user_id']) && $filters['user_id'] !== 'ALL') {
                $query->where('user_id', (int) $filters['user_id']);
            }
        }

        if (!empty($filters['status']) && $filters['status'] !== 'ALL') {
            $query->where('status', (string) $filters['status']);
        }

        if (!empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('nama_siswa', 'like', $like)
                        ->orWhere('nomor_induk', 'like', $like)
                        ->orWhere('uraian', 'like', $like)
                        ->orWhere('kategori', 'like', $like)
                        ->orWhere('perusahaan', 'like', $like);
                });
            }
        }

        return $query;
    }

    /**
     * Menghitung statistik status jurnal secara efisien melalui query agregat SQL (COUNT + GROUP BY).
     *
     * @return array{total: int, waiting: int, approved: int, revision: int}
     */
    public function getJournalStats(User $actor, ?int $targetUserId = null): array
    {
        $filters = $targetUserId !== null ? ['user_id' => $targetUserId] : [];
        $grouped = $this->buildActiveJournalsQuery($actor, $filters)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $waiting = (int) ($grouped[Journal::STATUS_MENUNGGU_GURU] ?? 0);
        $approved = (int) ($grouped[Journal::STATUS_DISETUJUI_FINAL] ?? 0);
        $revision = (int) ($grouped[Journal::STATUS_REVISI_GURU] ?? 0);

        return [
            'total' => $waiting + $approved + $revision,
            'waiting' => $waiting,
            'approved' => $approved,
            'revision' => $revision,
        ];
    }

    /**
     * Mengambil daftar jurnal aktif terpaginasi dengan proteksi RBAC & Anti-IDOR.
     *
     * @param array<string, mixed> $filters
     */
    public function paginateActiveJournals(User $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildActiveJournalsQuery($actor, $filters)
            ->with('activities')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil seluruh daftar jurnal aktif (untuk ekspor PDF/Excel/Cetak A4) dengan proteksi RBAC & Anti-IDOR.
     *
     * @param array<string, mixed> $filters
     * @return Collection<int, Journal>
     */
    public function getActiveJournals(User $actor, array $filters = []): Collection
    {
        return $this->buildActiveJournalsQuery($actor, $filters)
            ->with('activities')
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

        $query = Journal::query()->with('activities')->archivedDeleted();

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
     * Memeriksa apakah seorang siswa berada secara eksplisit dalam cakupan bimbingan guru terkait.
     */
    public function isStudentGuidedByGuru(User $student, User $guru): bool
    {
        return $student->isSiswa()
            && $student->guru_pembimbing_id !== null
            && (int) $student->guru_pembimbing_id === (int) $guru->id;
    }

    /**
     * Mengambil daftar siswa bimbingan beserta ringkasan jurnal aktif masing-masing siswa.
     *
     * @return Collection<int, User>
     */
    public function getGuidedStudents(User $actor, string $search = ''): Collection
    {
        if ($actor->isSiswa()) {
            throw new AuthorizationException('Akses ditolak: Siswa tidak diizinkan mengakses daftar siswa bimbingan.');
        }

        $query = User::query()
            ->where('role', User::ROLE_SISWA)
            ->with([
                'guruPembimbing',
                'journals' => fn ($jq) => $jq->where('is_deleted', false)
                    ->where('status', '!=', Journal::STATUS_DRAFT)
                    ->with('activities')
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id'),
            ]);

        if ($actor->isGuru()) {
            $query->where('guru_pembimbing_id', $actor->id);
        }

        $cleanSearch = trim($search);
        if ($cleanSearch !== '') {
            $like = '%' . $cleanSearch . '%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('nama', 'like', $like)
                    ->orWhere('nomor_induk', 'like', $like)
                    ->orWhere('kelas', 'like', $like)
                    ->orWhere('perusahaan', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('no_telepon', 'like', $like);
            });
        }

        return $query
            ->orderBy('kelas')
            ->orderBy('nama')
            ->get();
    }

    /**
     * Mengambil detail satu siswa bimbingan dengan proteksi RBAC & Anti-IDOR.
     */
    public function getGuidedStudentDetail(User $actor, User $student): User
    {
        if ($actor->isSiswa()) {
            throw new AuthorizationException('Akses ditolak: Siswa tidak diizinkan mengakses profil siswa lain.');
        }

        if (!$student->isSiswa()) {
            abort(404, 'Data siswa PKL tidak ditemukan.');
        }

        if ($actor->isGuru() && !$this->isStudentGuidedByGuru($student, $actor)) {
            throw new AuthorizationException('Akses ditolak: Siswa ini berada di bawah bimbingan Guru Pembimbing lain.');
        }

        return $student->loadMissing('guruPembimbing');
    }

    /**
     * Menyimpan file unggahan foto kegiatan ke disk public tanpa menghapus foto lama.
     *
     * @param array<int, array<string, mixed>> $validatedActivities
     * @return array<int, array<string, mixed>>
     */
    private function storeActivityPhotos(array $validatedActivities): array
    {
        $result = [];
        foreach ($validatedActivities as $item) {
            /** @var array<int, string> $allPaths */
            $allPaths = array_values($item['existing_photo_paths'] ?? []);

            /** @var array<int, UploadedFile> $uploadedList */
            $uploadedList = $item['uploaded_photos'] ?? [];
            foreach ($uploadedList as $uploaded) {
                if ($uploaded instanceof UploadedFile) {
                    $allPaths[] = $uploaded->store('journal-photos/' . now()->format('Y/m'), 'public');
                }
            }

            $result[] = [
                'urutan' => $item['urutan'],
                'kategori' => $item['kategori'],
                'jam_mulai' => $item['jam_mulai'],
                'jam_selesai' => $item['jam_selesai'],
                'uraian' => $item['uraian'],
                'kendala' => $item['kendala'],
                'photo_path' => $allPaths[0] ?? null,
                'photo_paths' => $allPaths,
            ];
        }

        return $result;
    }

    /**
     * Menyimpan tanda tangan PNG base64 sebagai berkas ringan di disk public (menghemat ukuran kolom DB & snapshot).
     */
    private function storeSignatureFile(string $signatureData): string
    {
        if (str_starts_with($signatureData, 'data:image/png;base64,')) {
            $rawBase64 = substr($signatureData, strlen('data:image/png;base64,'));
            $binary = base64_decode($rawBase64, true);
            if ($binary !== false && $binary !== '') {
                $path = 'journal-signatures/' . now()->format('Y/m') . '/' . Str::uuid()->toString() . '.png';
                Storage::disk('public')->put($path, $binary);

                return $path;
            }
        }

        return $signatureData;
    }

    /**
     * Menyusun ringkasan agregat untuk kolom utama tabel journals.
     *
     * @param array<int, array<string, mixed>> $activities
     * @return array{jam_mulai: string, jam_selesai: string, kategori: string, uraian: string, kendala: string|null}
     */
    private function summarizeActivities(array $activities): array
    {
        $starts = array_column($activities, 'jam_mulai');
        $ends = array_column($activities, 'jam_selesai');
        sort($starts);
        rsort($ends);

        $uniqueCategories = array_values(array_unique(array_column($activities, 'kategori')));
        if (count($uniqueCategories) === 1) {
            $kategoriSummary = $uniqueCategories[0];
        } else {
            $kategoriSummary = Str::limit(
                $uniqueCategories[0] . ' (+' . (count($uniqueCategories) - 1) . ' kategori)',
                95,
                ''
            );
        }

        if (count($activities) === 1) {
            $uraianSummary = $activities[0]['uraian'];
        } else {
            $lines = [];
            foreach ($activities as $a) {
                $lines[] = "{$a['urutan']}. [{$a['jam_mulai']}–{$a['jam_selesai']}] {$a['uraian']}";
            }
            $uraianSummary = implode("\n", $lines);
        }

        $kendalaList = [];
        foreach ($activities as $a) {
            if (!empty($a['kendala'])) {
                $kendalaList[] = count($activities) > 1
                    ? "Kegiatan #{$a['urutan']}: {$a['kendala']}"
                    : $a['kendala'];
            }
        }

        return [
            'jam_mulai' => $starts[0],
            'jam_selesai' => $ends[0],
            'kategori' => $kategoriSummary,
            'uraian' => $uraianSummary,
            'kendala' => !empty($kendalaList) ? implode("\n", $kendalaList) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(Journal $journal): array
    {
        $activitiesSnapshot = $journal->current_activities
            ->map(fn (JournalActivity $act) => [
                'urutan' => $act->urutan,
                'kategori' => $act->kategori,
                'jam_mulai' => $act->jam_mulai,
                'jam_selesai' => $act->jam_selesai,
                'uraian' => $act->uraian,
                'kendala' => $act->kendala,
                'photo_path' => $act->photo_path,
                'photo_paths' => $act->all_photo_paths,
            ])
            ->values()
            ->all();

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
            'activities' => $activitiesSnapshot,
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
