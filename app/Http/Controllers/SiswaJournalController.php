<?php

namespace App\Http\Controllers;

use App\Models\Journal;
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
        $user = $request->user();
        $statusFilter = (string) $request->query('status', 'ALL');
        $activeTab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'aktif';

        $editingJournal = null;
        if ($request->filled('edit')) {
            $candidate = Journal::query()->findOrFail((int) $request->query('edit'));
            if ($candidate->user_id !== $user->id) {
                abort(403, 'Akses ditolak: Anda tidak berhak mengakses jurnal milik siswa lain.');
            }
            if (!$candidate->isEditableBySiswa()) {
                return redirect()->route('siswa.dashboard')
                    ->with('error_message', 'Jurnal tersebut terkunci dan tidak dapat diedit.');
            }
            $editingJournal = $candidate;
            $activeTab = 'aktif';
        }

        $activeJournals = $this->journalService->getActiveJournals($user, [
            'status' => $statusFilter,
        ]);
        $allMyActiveForPrint = $this->journalService->getActiveJournals($user);
        $revisions = $this->journalService->getRevisions($user);
        $deletedJournals = $this->journalService->getDeletedJournals($user);

        return view('siswa.dashboard', [
            'user' => $user,
            'categories' => Journal::ALLOWED_CATEGORIES,
            'statusFilter' => $statusFilter,
            'activeTab' => $activeTab,
            'editingJournal' => $editingJournal,
            'activeJournals' => $activeJournals,
            'allMyActiveForPrint' => $allMyActiveForPrint,
            'revisions' => $revisions,
            'deletedJournals' => $deletedJournals,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->journalService->createJournal($request->user(), $request->all());

        return redirect()->route('siswa.dashboard')
            ->with('status_message', 'Jurnal berhasil ditandatangani Pemdis dan dikirim ke Guru Pembimbing.')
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
