<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\JournalRevision;
use App\Models\User;
use App\Services\JournalService;
use App\Support\PdfExporter;
use App\Support\XlsxExporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuditController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly PdfExporter $pdfExporter,
        private readonly XlsxExporter $xlsxExporter,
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
            ->get(['id', 'nama', 'nomor_induk']);

        $stats = [
            'active' => Journal::query()->active()->count(),
            'revisions' => JournalRevision::query()->count(),
            'deleted' => Journal::query()->archivedDeleted()->count(),
        ];

        $activeJournals = $activeTab === 'aktif'
            ? $this->journalService->paginateActiveJournals($admin, [
                'user_id' => $targetUserId ?? 'ALL',
                'status' => $statusFilter,
            ], 15)
            : null;
        $revisions = $activeTab === 'revisi'
            ? $this->journalService->getRevisions($admin, $targetUserId)
            : collect();
        $deletedJournals = $activeTab === 'terhapus'
            ? $this->journalService->getDeletedJournals($admin, $targetUserId)
            : collect();

        return view('admin.dashboard', [
            'user' => $admin,
            'activeTab' => $activeTab,
            'siswaList' => $siswaList,
            'selectedSiswa' => $targetUserId ? (string) $targetUserId : 'ALL',
            'statusFilter' => $statusFilter,
            'stats' => $stats,
            'activeJournals' => $activeJournals,
            'revisions' => $revisions,
            'deletedJournals' => $deletedJournals,
        ]);
    }

    public function rekap(Request $request): View
    {
        $admin = $request->user();
        $search = (string) $request->query('search', '');
        $students = $this->journalService->getGuidedStudents($admin, $search);
        $journalStats = $this->journalService->getJournalStats($admin);

        $stats = [
            'students' => User::query()->where('role', User::ROLE_SISWA)->count(),
            'total' => $journalStats['total'],
            'approved' => $journalStats['approved'],
            'waiting' => $journalStats['waiting'],
            'revision' => $journalStats['revision'],
        ];

        return view('admin.rekap', [
            'user' => $admin,
            'students' => $students,
            'stats' => $stats,
            'search' => $search,
        ]);
    }

    public function exportOverallPdf(Request $request): Response
    {
        $admin = $request->user();
        $students = $this->journalService->getGuidedStudents($admin);
        $journals = $this->journalService->getActiveJournals($admin);

        $pdfBytes = $this->pdfExporter->buildOverallPdf($admin, $students, $journals);
        $filename = 'rekap-sekolah-jurnal-pkl-' . now()->format('Y-m-d') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportOverallExcel(Request $request): Response
    {
        $admin = $request->user();
        $students = $this->journalService->getGuidedStudents($admin);
        $journals = $this->journalService->getActiveJournals($admin);

        $xlsxBytes = $this->xlsxExporter->buildOverallWorkbook($admin, $students, $journals);
        $filename = 'rekap-sekolah-jurnal-pkl-' . now()->format('Y-m-d') . '.xlsx';

        return response($xlsxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportStudentPdf(Request $request, User $student): Response
    {
        $admin = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($admin, $student);
        $journals = $this->journalService->getActiveJournals($admin, [
            'user_id' => $student->id,
        ]);

        $pdfBytes = $this->pdfExporter->buildStudentPdf($admin, $student, $journals);
        $slug = Str::slug($student->nama) ?: 'siswa';
        $filename = "jurnal-pkl-{$student->nomor_induk}-{$slug}-" . now()->format('Y-m-d') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportStudentExcel(Request $request, User $student): Response
    {
        $admin = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($admin, $student);
        $journals = $this->journalService->getActiveJournals($admin, [
            'user_id' => $student->id,
        ]);

        $xlsxBytes = $this->xlsxExporter->buildStudentWorkbook($admin, $student, $journals);
        $slug = Str::slug($student->nama) ?: 'siswa';
        $filename = "jurnal-pkl-{$student->nomor_induk}-{$slug}-" . now()->format('Y-m-d') . '.xlsx';

        return response($xlsxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
