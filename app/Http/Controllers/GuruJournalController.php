<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuruJournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', 'ALL');
        $search = (string) $request->query('search', '');

        $allActive = $this->journalService->getActiveJournals($user);
        $journals = $this->journalService->getActiveJournals($user, [
            'status' => $statusFilter,
            'search' => $search,
        ]);

        $stats = [
            'total' => $allActive->count(),
            'waiting' => $allActive->where('status', Journal::STATUS_MENUNGGU_GURU)->count(),
            'approved' => $allActive->where('status', Journal::STATUS_DISETUJUI_FINAL)->count(),
            'revision' => $allActive->where('status', Journal::STATUS_REVISI_GURU)->count(),
        ];

        return view('guru.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'journals' => $journals,
        ]);
    }

    public function approve(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->approveJournal(
            $request->user(),
            $journal,
            $request->input('guru_note')
        );

        return redirect()->route('guru.dashboard', $request->only(['status', 'search']))
            ->with('status_message', 'Jurnal berhasil disetujui final.');
    }

    public function revise(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->requestRevision(
            $request->user(),
            $journal,
            (string) $request->input('guru_note', '')
        );

        return redirect()->route('guru.dashboard', $request->only(['status', 'search']))
            ->with('status_message', 'Permintaan revisi telah dikirim ke siswa.');
    }
}
