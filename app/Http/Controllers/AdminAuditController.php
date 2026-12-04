<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {}

    public function dashboard(Request $request): View
    {
        $admin = $request->user();
        $activeTab = in_array($request->query('tab'), ['aktif', 'revisi', 'terhapus'], true)
            ? (string) $request->query('tab')
            : 'aktif';

        $siswaIdRaw = $request->query('siswa_id', 'ALL');
        $targetUserId = ($siswaIdRaw !== 'ALL' && is_numeric($siswaIdRaw)) ? (int) $siswaIdRaw : null;
        $statusFilter = (string) $request->query('status', 'ALL');

        $siswaList = User::query()
            ->where('role', User::ROLE_SISWA)
            ->orderBy('nama')
            ->get();

        $allActiveCount = $this->journalService->getActiveJournals($admin)->count();
        $allRevisionsCount = $this->journalService->getRevisions($admin)->count();
        $allDeletedCount = $this->journalService->getDeletedJournals($admin)->count();

        $activeJournals = $this->journalService->getActiveJournals($admin, [
            'user_id' => $targetUserId ?? 'ALL',
            'status' => $statusFilter,
        ]);
        $revisions = $this->journalService->getRevisions($admin, $targetUserId);
        $deletedJournals = $this->journalService->getDeletedJournals($admin, $targetUserId);

        return view('admin.dashboard', [
            'user' => $admin,
            'activeTab' => $activeTab,
            'siswaList' => $siswaList,
            'selectedSiswa' => $targetUserId ? (string) $targetUserId : 'ALL',
            'statusFilter' => $statusFilter,
            'stats' => [
                'active' => $allActiveCount,
                'revisions' => $allRevisionsCount,
                'deleted' => $allDeletedCount,
            ],
            'activeJournals' => $activeJournals,
            'revisions' => $revisions,
            'deletedJournals' => $deletedJournals,
        ]);
    }
}
