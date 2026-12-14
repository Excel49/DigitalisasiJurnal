<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Journal;
use App\Models\JournalRevision;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiswaJournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {}

    public function dashboard(Request $request): View|RedirectResponse
    {
        if ($request->filled('edit')) {
            return redirect()->route('siswa.journals.create', ['edit' => $request->query('edit')]);
        }

        if ($request->query('tab') === 'riwayat') {
            return redirect()->route('siswa.journals.history', ['tab' => 'terhapus']);
        }

        $user = $request->user();
        $journalStats = $this->journalService->getJournalStats($user);

        $draftCount = Journal::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('status', Journal::STATUS_DRAFT)
            ->count();

        $stats = [
            'total' => $journalStats['total'],
            'waiting' => $journalStats['waiting'],
            'approved' => $journalStats['approved'],
            'revision' => $journalStats['revision'],
            'draft' => $draftCount,
            'revisions_log' => JournalRevision::query()->where('user_id', $user->id)->count(),
            'deleted' => Journal::query()->archivedDeleted()->where('user_id', $user->id)->count(),
        ];

        $todayStr = now()->format('Y-m-d');

        $todayAttendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $todayStr)
            ->first();

        $todayJournal = Journal::query()
            ->active()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $todayStr)
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END ASC', [Journal::STATUS_DRAFT])
            ->latest('id')
            ->first();

        $firstRevisionJournal = Journal::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('status', Journal::STATUS_REVISI_GURU)
            ->orderByDesc('tanggal')
            ->first();

        return view('siswa.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'todayAttendance' => $todayAttendance,
            'todayJournal' => $todayJournal,
            'firstRevisionJournal' => $firstRevisionJournal,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $editingJournal = null;
        $draftJournal = null;

        if ($request->filled('edit')) {
            $candidate = Journal::query()->with('activities')->findOrFail((int) $request->query('edit'));
            if ($candidate->user_id !== $user->id) {
                abort(403, 'Akses ditolak: Anda tidak berhak mengakses jurnal milik siswa lain.');
            }
            if (!$candidate->isEditableBySiswa()) {
                return redirect()->route('siswa.journals.history')
                    ->with('error_message', 'Jurnal tersebut terkunci dan tidak dapat diedit.');
            }
            if ($candidate->isDraft()) {
                $draftJournal = $candidate;
            } else {
                $editingJournal = $candidate;
            }
        } elseif ($request->filled('draft')) {
            $candidate = Journal::query()->with('activities')->findOrFail((int) $request->query('draft'));
            if ($candidate->user_id !== $user->id) {
                abort(403, 'Akses ditolak: Anda tidak berhak mengakses draft milik siswa lain.');
            }
            if ($candidate->is_deleted || !$candidate->isDraft()) {
                return redirect()->route('siswa.journals.history')
                    ->with('error_message', 'Draft jurnal tersebut sudah dikirim atau tidak tersedia lagi.');
            }
            $draftJournal = $candidate;
        } elseif (!$request->boolean('new')) {
            $draftJournal = Journal::query()
                ->with('activities')
                ->active()
                ->where('user_id', $user->id)
                ->where('status', Journal::STATUS_DRAFT)
                ->whereDate('tanggal', now()->format('Y-m-d'))
                ->latest('id')
                ->first();
        }

        return view('siswa.input', [
            'user' => $user,
            'categories' => Journal::ALLOWED_CATEGORIES,
            'editingJournal' => $editingJournal,
            'draftJournal' => $draftJournal,
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', 'ALL');
        $tabRaw = (string) $request->query('tab', 'aktif');
        $activeTab = in_array($tabRaw, ['aktif', 'revisi', 'terhapus'], true) ? $tabRaw : 'aktif';

        $journalStats = $this->journalService->getJournalStats($user);
        $draftCount = Journal::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('status', Journal::STATUS_DRAFT)
            ->count();

        $activeJournals = $this->journalService->paginateActiveJournals($user, [
            'status' => $statusFilter,
        ], 15);
        $revisions = $activeTab === 'revisi' ? $this->journalService->getRevisions($user) : collect();
        $deletedJournals = $activeTab === 'terhapus' ? $this->journalService->getDeletedJournals($user) : collect();

        $counts = [
            'aktif' => $journalStats['total'] + $draftCount,
            'draft' => $draftCount,
            'revisi' => JournalRevision::query()->where('user_id', $user->id)->count(),
            'terhapus' => Journal::query()->archivedDeleted()->where('user_id', $user->id)->count(),
        ];

        return view('siswa.history', [
            'user' => $user,
            'statusFilter' => $statusFilter,
            'activeTab' => $activeTab,
            'counts' => $counts,
            'activeJournals' => $activeJournals,
            'revisions' => $revisions,
            'deletedJournals' => $deletedJournals,
        ]);
    }

    public function show(Request $request, Journal $journal): View
    {
        $user = $request->user();
        if ($journal->user_id !== $user->id) {
            abort(403, 'Akses ditolak: Anda tidak berhak mengakses jurnal milik siswa lain.');
        }

        $journal->load('activities');
        $journalRevisions = JournalRevision::query()
            ->where('journal_id', $journal->id)
            ->where('user_id', $user->id)
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->get();

        return view('siswa.show', [
            'user' => $user,
            'journal' => $journal,
            'journalRevisions' => $journalRevisions,
        ]);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $draft = $this->journalService->saveDraft($request->user(), $request->all());

        return redirect()->route('siswa.journals.create', ['draft' => $draft->id])
            ->with('status_message', 'Draft kegiatan berhasil disimpan. Anda dapat melanjutkan mengisi kegiatan atau meminta TTD Pemdis nanti.')
            ->with('clear_draft', true);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->journalService->createJournal($request->user(), $request->all());

        return redirect()->route('siswa.dashboard')
            ->with('status_message', 'Jurnal beserta seluruh kegiatan dan fotonya berhasil ditandatangani Pemdis dan dikirim ke Guru Pembimbing.')
            ->with('clear_draft', true);
    }

    public function update(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->editJournal($request->user(), $journal, $request->all());

        return redirect()->route('siswa.dashboard')
            ->with('status_message', 'Perbaikan jurnal berhasil disimpan dan dikirim kembali ke Guru Pembimbing.');
    }

    public function softDelete(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->softDeleteJournal(
            $request->user(),
            $journal,
            (string) $request->input('reason', '')
        );

        return redirect()->route('siswa.dashboard', ['tab' => 'riwayat'])
            ->with('status_message', 'Jurnal berhasil dipindahkan ke Arsip Terhapus.');
    }

    public function print(Request $request): View
    {
        $user = $request->user();
        $allJournals = $this->journalService->getActiveJournals($user, ['exclude_drafts' => true]);

        $selectedJournalId = $request->filled('journal_id') ? (int) $request->query('journal_id') : null;
        $tanggalDari = trim((string) $request->query('tanggal_dari', ''));
        $tanggalSampai = trim((string) $request->query('tanggal_sampai', ''));

        $journals = $allJournals;

        if ($selectedJournalId !== null && $selectedJournalId > 0) {
            $journals = $allJournals
                ->where('id', $selectedJournalId)
                ->values();
        } else {
            if ($tanggalDari !== '') {
                $journals = $journals
                    ->filter(fn (Journal $j) => $j->tanggal->format('Y-m-d') >= $tanggalDari)
                    ->values();
            }
            if ($tanggalSampai !== '') {
                $journals = $journals
                    ->filter(fn (Journal $j) => $j->tanggal->format('Y-m-d') <= $tanggalSampai)
                    ->values();
            }
        }

        return view('siswa.print', [
            'user' => $user,
            'journals' => $journals,
            'allJournals' => $allJournals,
            'selectedJournalId' => $selectedJournalId,
            'tanggalDari' => $tanggalDari,
            'tanggalSampai' => $tanggalSampai,
        ]);
    }
}
