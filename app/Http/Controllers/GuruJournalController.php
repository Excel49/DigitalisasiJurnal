<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use App\Services\JournalService;
use App\Support\PdfExporter;
use App\Support\XlsxExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuruJournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly PdfExporter $pdfExporter,
        private readonly XlsxExporter $xlsxExporter,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', 'ALL');
        $search = (string) $request->query('search', '');
        $studentFilterRaw = $request->query('student_id', 'ALL');
        $selectedStudentId = ($studentFilterRaw !== 'ALL' && is_numeric($studentFilterRaw))
            ? (int) $studentFilterRaw
            : null;

        $students = $this->journalService->getGuidedStudents($user);
        $allActive = $this->journalService->getActiveJournals($user);
        $journals = $this->journalService->getActiveJournals($user, [
            'status' => $statusFilter,
            'search' => $search,
            'user_id' => $selectedStudentId ?? 'ALL',
        ]);

        $stats = [
            'students' => $students->count(),
            'total' => $allActive->count(),
            'waiting' => $allActive->where('status', Journal::STATUS_MENUNGGU_GURU)->count(),
            'approved' => $allActive->where('status', Journal::STATUS_DISETUJUI_FINAL)->count(),
            'revision' => $allActive->where('status', Journal::STATUS_REVISI_GURU)->count(),
        ];

        return view('guru.dashboard', [
            'user' => $user,
            'students' => $students,
            'selectedStudentId' => $selectedStudentId ? (string) $selectedStudentId : 'ALL',
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'journals' => $journals,
        ]);
    }

    public function showStudent(Request $request, User $student): View
    {
        $guru = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($guru, $student);
        $statusFilter = (string) $request->query('status', 'ALL');

        $allStudentJournals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
        ]);
        $filteredJournals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
            'status' => $statusFilter,
        ]);

        $totalActivities = $allStudentJournals->sum(
            fn (Journal $j) => $j->current_activities->count()
        );
        $totalPhotos = $allStudentJournals->sum(
            fn (Journal $j) => $j->total_photos_count
        );

        $studentStats = [
            'total' => $allStudentJournals->count(),
            'waiting' => $allStudentJournals->where('status', Journal::STATUS_MENUNGGU_GURU)->count(),
            'approved' => $allStudentJournals->where('status', Journal::STATUS_DISETUJUI_FINAL)->count(),
            'revision' => $allStudentJournals->where('status', Journal::STATUS_REVISI_GURU)->count(),
            'activities' => $totalActivities,
            'photos' => $totalPhotos,
            'latest_pemdis' => $allStudentJournals->first()?->pemdis_name,
            'last_date' => $allStudentJournals->first()?->tanggal?->format('d/m/Y'),
        ];

        return view('guru.student-show', [
            'user' => $guru,
            'student' => $student,
            'studentStats' => $studentStats,
            'statusFilter' => $statusFilter,
            'journals' => $filteredJournals,
        ]);
    }

    public function exportOverallPdf(Request $request): Response
    {
        $guru = $request->user();
        $students = $this->journalService->getGuidedStudents($guru);
        $journals = $this->journalService->getActiveJournals($guru);

        $pdfBytes = $this->pdfExporter->buildOverallPdf($guru, $students, $journals);
        $filename = 'rekap-keseluruhan-jurnal-pkl-' . now()->format('Y-m-d') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportOverallExcel(Request $request): Response
    {
        $guru = $request->user();
        $students = $this->journalService->getGuidedStudents($guru);
        $journals = $this->journalService->getActiveJournals($guru);

        $xlsxBytes = $this->xlsxExporter->buildOverallWorkbook($guru, $students, $journals);
        $filename = 'rekap-keseluruhan-jurnal-pkl-' . now()->format('Y-m-d') . '.xlsx';

        return response($xlsxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportStudentPdf(Request $request, User $student): Response
    {
        $guru = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($guru, $student);
        $journals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
        ]);

        $pdfBytes = $this->pdfExporter->buildStudentPdf($guru, $student, $journals);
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
        $guru = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($guru, $student);
        $journals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
        ]);

        $xlsxBytes = $this->xlsxExporter->buildStudentWorkbook($guru, $student, $journals);
        $slug = Str::slug($student->nama) ?: 'siswa';
        $filename = "jurnal-pkl-{$student->nomor_induk}-{$slug}-" . now()->format('Y-m-d') . '.xlsx';

        return response($xlsxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function approve(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->approveJournal(
            $request->user(),
            $journal,
            $request->input('guru_note')
        );

        if ($request->filled('return_student')) {
            return redirect()
                ->route('guru.students.show', array_filter([
                    'student' => (int) $request->query('return_student'),
                    'status' => $request->query('status'),
                ]))
                ->with('status_message', 'Jurnal berhasil disetujui final.');
        }

        return redirect()->route('guru.dashboard', $request->only(['status', 'search', 'student_id']))
            ->with('status_message', 'Jurnal berhasil disetujui final.');
    }

    public function revise(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->requestRevision(
            $request->user(),
            $journal,
            (string) $request->input('guru_note', '')
        );

        if ($request->filled('return_student')) {
            return redirect()
                ->route('guru.students.show', array_filter([
                    'student' => (int) $request->query('return_student'),
                    'status' => $request->query('status'),
                ]))
                ->with('status_message', 'Permintaan revisi telah dikirim ke siswa.');
        }

        return redirect()->route('guru.dashboard', $request->only(['status', 'search', 'student_id']))
            ->with('status_message', 'Permintaan revisi telah dikirim ke siswa.');
    }
}
