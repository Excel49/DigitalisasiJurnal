<?php

namespace App\Http\Controllers;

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
        $allActive = $this->journalService->getActiveJournals($user);
        $revisions = $this->journalService->getRevisions($user);
        $deletedJournals = $this->journalService->getDeletedJournals($user);

        $stats = [
            'total' => $allActive->count(),
            'waiting' => $allActive->where('status', Journal::STATUS_MENUNGGU_GURU)->count(),
            'approved' => $allActive->where('status', Journal::STATUS_DISETUJUI_FINAL)->count(),
            'revision' => $allActive->where('status', Journal::STATUS_REVISI_GURU)->count(),
            'revisions_log' => $revisions->count(),
            'deleted' => $deletedJournals->count(),
        ];

        $revisionJournals = $allActive->where('status', Journal::STATUS_REVISI_GURU)->values();
        $recentJournals = $allActive->take(5);

        return view('siswa.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'revisionJournals' => $revisionJournals,
            'recentJournals' => $recentJournals,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $editingJournal = null;

        if ($request->filled('edit')) {
            $candidate = Journal::query()->with('activities')->findOrFail((int) $request->query('edit'));
            if ($candidate->user_id !== $user->id) {
                abort(403, 'Akses ditolak: Anda tidak berhak mengakses jurnal milik siswa lain.');
            }
            if (!$candidate->isEditableBySiswa()) {
                return redirect()->route('siswa.journals.history')
                    ->with('error_message', 'Jurnal tersebut terkunci dan tidak dapat diedit.');
            }
            $editingJournal = $candidate;
        }

        return view('siswa.input', [
            'user' => $user,
            'categories' => Journal::ALLOWED_CATEGORIES,
            'editingJournal' => $editingJournal,
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', 'ALL');
        $tabRaw = (string) $request->query('tab', 'aktif');
        $activeTab = in_array($tabRaw, ['aktif', 'revisi', 'terhapus'], true) ? $tabRaw : 'aktif';

        $allActive = $this->journalService->getActiveJournals($user);
        $activeJournals = $this->journalService->getActiveJournals($user, [
            'status' => $statusFilter,
        ]);
        $revisions = $this->journalService->getRevisions($user);
        $deletedJournals = $this->journalService->getDeletedJournals($user);

        $counts = [
            'aktif' => $allActive->count(),
            'revisi' => $revisions->count(),
            'terhapus' => $deletedJournals->count(),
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
            ->with('status_message', 'Perbaikan jurnal berhasil disahkan ulang oleh Pemdis dan dikirim ke Guru Pembimbing.');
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
        $journals = $this->journalService->getActiveJournals($user);

        return view('siswa.print', [
            'user' => $user,
            'journals' => $journals,
        ]);
    }
}
