<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Journal;
use App\Models\JournalActivity;
use App\Models\JournalRevision;
use App\Models\User;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {}

    public function profilePhoto(User $user): StreamedResponse
    {
        if (!$user->profile_photo_path || str_starts_with($user->profile_photo_path, 'data:image/')) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        $cleanPath = ltrim(str_replace('..', '', $user->profile_photo_path), '/');

        if (!Storage::disk('public')->exists($cleanPath)) {
            abort(404, 'File foto profil tidak ditemukan.');
        }

        return Storage::disk('public')->response($cleanPath);
    }

    public function activityPhoto(Request $request, string $path): StreamedResponse
    {
        $cleanPath = ltrim(str_replace('..', '', $path), '/');
        $user = $request->user();
        $likeNeedle = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], basename($cleanPath)) . '%';

        $candidates = JournalActivity::query()
            ->with('journal.user')
            ->where(function ($q) use ($cleanPath, $likeNeedle): void {
                $q->where('photo_path', $cleanPath)
                    ->orWhere('photo_paths', 'like', $likeNeedle);
            })
            ->latest('id')
            ->get();

        /** @var JournalActivity|null $activity */
        $activity = $candidates->first(
            fn (JournalActivity $act) => in_array($cleanPath, $act->all_photo_paths, true)
        );

        if (!$activity) {
            abort(404, 'Data foto kegiatan tidak ditemukan.');
        }

        $journal = $activity->journal;

        // Anti-IDOR: Siswa hanya boleh melihat/mengunduh foto kegiatan miliknya sendiri
        if ($user->isSiswa() && $journal->user_id !== $user->id) {
            abort(403, 'Akses ditolak: Anda tidak berhak mengakses foto kegiatan siswa lain.');
        }

        // Anti-IDOR & RBAC Guru: Hanya boleh mengakses foto jurnal aktif versi terbaru milik siswa bimbingannya sendiri
        if ($user->isGuru()) {
            if ($journal->is_deleted || $journal->isDraft() || $activity->journal_version !== $journal->version) {
                abort(403, 'Akses ditolak untuk foto arsip, draft, atau versi revisi lama.');
            }
            if (!$journal->user || !$this->journalService->isStudentGuidedByGuru($journal->user, $user)) {
                abort(403, 'Akses ditolak: Foto ini milik siswa di bawah bimbingan Guru Pembimbing lain.');
            }
        } elseif ($user->isAdmin() && $journal->isDraft()) {
            abort(403, 'Akses ditolak: Draft pribadi siswa belum dikirimkan.');
        }

        if (!Storage::disk('public')->exists($cleanPath)) {
            abort(404, 'File foto kegiatan tidak ditemukan.');
        }

        if ($request->boolean('download')) {
            $pos = array_search($cleanPath, $activity->all_photo_paths, true);
            $photoNum = ($pos !== false ? (int) $pos : 0) + 1;
            $ext = pathinfo($cleanPath, PATHINFO_EXTENSION) ?: 'jpg';
            $dateStr = $journal->tanggal ? $journal->tanggal->format('Y-m-d') : 'jurnal';
            $downloadFilename = "jurnal-{$dateStr}-kegiatan-{$activity->urutan}-foto-{$photoNum}.{$ext}";

            return Storage::disk('public')->download($cleanPath, $downloadFilename);
        }

        return Storage::disk('public')->response($cleanPath);
    }

    public function signature(Request $request, string $path): StreamedResponse
    {
        $cleanPath = ltrim(str_replace('..', '', $path), '/');
        $user = $request->user();

        $journal = Journal::query()
            ->with('user')
            ->where('signature_data', $cleanPath)
            ->latest('id')
            ->first();

        $isRevisionOnly = false;
        if (!$journal) {
            $likeNeedle = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], basename($cleanPath)) . '%';
            $rev = JournalRevision::query()
                ->with('journal.user')
                ->where('snapshot', 'like', $likeNeedle)
                ->latest('id')
                ->get()
                ->first(fn (JournalRevision $r) => ($r->snapshot['signature_data'] ?? '') === $cleanPath);

            if (!$rev || !$rev->journal) {
                abort(404, 'Data tanda tangan tidak ditemukan.');
            }

            $journal = $rev->journal;
            $isRevisionOnly = true;
        }

        if ($user->isSiswa() && $journal->user_id !== $user->id) {
            abort(403, 'Akses ditolak: Tanda tangan milik siswa lain.');
        }

        if ($user->isGuru()) {
            if ($isRevisionOnly || $journal->is_deleted) {
                abort(403, 'Akses ditolak untuk tanda tangan arsip atau versi revisi lama.');
            }
            if (!$journal->user || !$this->journalService->isStudentGuidedByGuru($journal->user, $user)) {
                abort(403, 'Akses ditolak: Siswa berada di bawah bimbingan Guru Pembimbing lain.');
            }
        }

        if (!Storage::disk('public')->exists($cleanPath)) {
            abort(404, 'Berkas tanda tangan tidak ditemukan.');
        }

        return Storage::disk('public')->response($cleanPath);
    }

    public function attendanceSelfie(Request $request, string $path): StreamedResponse
    {
        $cleanPath = ltrim(str_replace('..', '', $path), '/');
        $user = $request->user();

        $attendance = Attendance::query()
            ->with('user')
            ->where(function ($q) use ($cleanPath): void {
                $q->where('check_in_selfie_path', $cleanPath)
                    ->orWhere('check_out_selfie_path', $cleanPath);
            })
            ->latest('id')
            ->first();

        if (!$attendance) {
            abort(404, 'Data foto selfie absensi tidak ditemukan.');
        }

        if ($user->isSiswa() && $attendance->user_id !== $user->id) {
            abort(403, 'Akses ditolak: Anda tidak berhak melihat foto selfie absensi siswa lain.');
        }

        if ($user->isGuru()) {
            if (!$attendance->user || !$this->journalService->isStudentGuidedByGuru($attendance->user, $user)) {
                abort(403, 'Akses ditolak: Foto selfie ini milik siswa bimbingan Guru Pembimbing lain.');
            }
        }

        if (!Storage::disk('public')->exists($cleanPath)) {
            abort(404, 'Berkas foto selfie absensi tidak ditemukan.');
        }

        return Storage::disk('public')->response($cleanPath);
    }
}
