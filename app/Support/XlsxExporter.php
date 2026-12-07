<?php

namespace App\Support;

use App\Models\Journal;
use App\Models\JournalActivity;
use App\Models\User;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class XlsxExporter
{
    /**
     * Membangun file Excel (.xlsx) rekap keseluruhan siswa bimbingan beserta seluruh jurnalnya.
     *
     * @param Collection<int, User> $students
     * @param Collection<int, Journal> $journals
     */
    public function buildOverallWorkbook(User $actor, Collection $students, Collection $journals): string
    {
        $downloadedAt = now()->format('d/m/Y H:i');

        $studentRows = [];
        foreach ($students->values() as $idx => $student) {
            $sJournals = $student->journals;
            $latestJournal = $sJournals->first();
            $studentRows[] = [
                $idx + 1,
                $student->kode_user,
                $student->nomor_induk,
                $student->nama,
                $student->kelas,
                $student->perusahaan ?? '-',
                $student->email ?? '-',
                $student->no_telepon ?? '-',
                $sJournals->count(),
                $sJournals->where('status', Journal::STATUS_DISETUJUI_FINAL)->count(),
                $sJournals->where('status', Journal::STATUS_MENUNGGU_GURU)->count(),
                $sJournals->where('status', Journal::STATUS_REVISI_GURU)->count(),
                $latestJournal?->tanggal?->format('d/m/Y') ?? '-',
            ];
        }

        $journalRows = [];
        foreach ($journals->values() as $idx => $journal) {
            $activities = $journal->current_activities;
            $activityLines = [];
            foreach ($activities as $act) {
                $line = "#{$act->urutan} [{$act->jam_mulai}-{$act->jam_selesai}] ({$act->kategori}) {$act->uraian}";
                if ($act->kendala) {
                    $line .= " | Kendala: {$act->kendala}";
                }
                $activityLines[] = $line;
            }

            $journalRows[] = [
                $idx + 1,
                $journal->nomor_induk,
                $journal->nama_siswa,
                $journal->kelas,
                $journal->perusahaan,
                $journal->tanggal->format('d/m/Y'),
                "{$journal->jam_mulai} - {$journal->jam_selesai}",
                $activities->count(),
                $journal->kategori,
                !empty($activityLines) ? implode("\n", $activityLines) : $journal->uraian,
                $journal->kendala ?? '-',
                $journal->total_photos_count,
                $journal->pemdis_name,
                $journal->signed_at?->format('d/m/Y H:i') ?? '-',
                $journal->status_label,
                $journal->guru_approved_by ?? '-',
                $journal->guru_approved_at?->format('d/m/Y H:i') ?? '-',
                $journal->guru_note ?? '-',
            ];
        }

        return $this->generateXlsx([
            [
                'title' => 'Daftar Siswa Bimbingan',
                'banner_title' => 'REKAPITULASI DATA SISWA BIMBINGAN PKL — SMK PRAKARYA INTERNASIONAL BANDUNG',
                'meta_lines' => [
                    "Pembimbing / Pengunduh: {$actor->nama} ({$actor->nomor_induk}) | Diunduh pada: {$downloadedAt}",
                    'Total Siswa Bimbingan: ' . $students->count() . ' Siswa | Total Jurnal Aktif: ' . $journals->count() . ' Jurnal',
                ],
                'headings' => [
                    'No',
                    'Kode',
                    'NIS / Nomor Induk',
                    'Nama Lengkap Siswa',
                    'Kelas',
                    'Perusahaan / Tempat PKL',
                    'Email',
                    'No. Telepon',
                    'Total Jurnal',
                    'Disetujui Final',
                    'Menunggu Validasi',
                    'Perlu Revisi',
                    'Jurnal Terakhir',
                ],
                'rows' => $studentRows,
                'col_widths' => [6, 9, 18, 28, 16, 30, 28, 18, 13, 15, 17, 13, 15],
            ],
            [
                'title' => 'Seluruh Jurnal Siswa',
                'banner_title' => 'DATA KESELURUHAN JURNAL HARIAN PKL SISWA — SMK PRAKARYA INTERNASIONAL BANDUNG',
                'meta_lines' => [
                    "Pembimbing / Pengunduh: {$actor->nama} ({$actor->nomor_induk}) | Diunduh pada: {$downloadedAt}",
                ],
                'headings' => [
                    'No',
                    'NIS',
                    'Nama Siswa',
                    'Kelas',
                    'Perusahaan PKL',
                    'Tanggal',
                    'Jam Kerja',
                    'Jml Kegiatan',
                    'Kategori',
                    'Rincian Kegiatan Harian',
                    'Kendala',
                    'Jml Foto',
                    'Pembimbing Perusahaan',
                    'Waktu TTD Pemdis',
                    'Status Validasi',
                    'Disetujui Oleh',
                    'Waktu Validasi',
                    'Catatan Guru',
                ],
                'rows' => $journalRows,
                'col_widths' => [6, 15, 25, 14, 28, 13, 15, 13, 24, 52, 28, 10, 22, 18, 16, 22, 18, 30],
            ],
        ]);
    }

    /**
     * Membangun file Excel (.xlsx) khusus data profil & jurnal harian satu siswa.
     *
     * @param Collection<int, Journal> $journals
     */
    public function buildStudentWorkbook(User $actor, User $student, Collection $journals): string
    {
        $downloadedAt = now()->format('d/m/Y H:i');
        $guruName = $student->guruPembimbing?->nama ?? ($actor->isGuru() ? $actor->nama : '-');

        $approvedCount = $journals->where('status', Journal::STATUS_DISETUJUI_FINAL)->count();
        $waitingCount = $journals->where('status', Journal::STATUS_MENUNGGU_GURU)->count();
        $revisionCount = $journals->where('status', Journal::STATUS_REVISI_GURU)->count();

        $dailyRows = [];
        $activityRows = [];
        $actCounter = 1;

        foreach ($journals->values() as $idx => $journal) {
            $activities = $journal->current_activities;
            $lines = [];

            /** @var JournalActivity $act */
            foreach ($activities as $act) {
                $lines[] = "#{$act->urutan} [{$act->jam_mulai}-{$act->jam_selesai}] ({$act->kategori}) {$act->uraian}";

                $activityRows[] = [
                    $actCounter++,
                    $journal->tanggal->format('d/m/Y'),
                    $journal->formatted_hari_tanggal,
                    $act->urutan,
                    $act->jam_mulai,
                    $act->jam_selesai,
                    $act->kategori,
                    $act->uraian,
                    $act->kendala ?? '-',
                    count($act->all_photo_paths),
                    $journal->pemdis_name,
                    $journal->status_label,
                    $journal->guru_note ?? '-',
                ];
            }

            $dailyRows[] = [
                $idx + 1,
                $journal->tanggal->format('d/m/Y'),
                $journal->formatted_hari_tanggal,
                "{$journal->jam_mulai} - {$journal->jam_selesai}",
                $activities->count(),
                $journal->kategori,
                !empty($lines) ? implode("\n", $lines) : $journal->uraian,
                $journal->kendala ?? '-',
                $journal->total_photos_count,
                $journal->pemdis_name,
                $journal->signed_at?->format('d/m/Y H:i') ?? '-',
                $journal->status_label,
                $journal->guru_approved_by ?? '-',
                $journal->guru_note ?? '-',
            ];
        }

        return $this->generateXlsx([
            [
                'title' => 'Data & Jurnal Siswa',
                'banner_title' => "REKAPITULASI JURNAL PKL SISWA — {$student->nama} ({$student->nomor_induk})",
                'meta_lines' => [
                    "Nama Siswa: {$student->nama} | NIS: {$student->nomor_induk} | Kelas: {$student->kelas} | Perusahaan: " . ($student->perusahaan ?? '-'),
                    'Email: ' . ($student->email ?? '-') . ' | No. Telepon: ' . ($student->no_telepon ?? '-') . " | Guru Pembimbing: {$guruName}",
                    "Ringkasan Jurnal: Total {$journals->count()} | Disetujui Final: {$approvedCount} | Menunggu: {$waitingCount} | Revisi: {$revisionCount} | Diunduh: {$downloadedAt}",
                ],
                'headings' => [
                    'No',
                    'Tanggal',
                    'Hari & Tanggal',
                    'Jam Kerja',
                    'Jml Kegiatan',
                    'Kategori',
                    'Rincian Kegiatan Harian',
                    'Kendala',
                    'Jml Foto',
                    'Pembimbing Perusahaan',
                    'Waktu TTD Pemdis',
                    'Status Validasi',
                    'Disetujui Oleh',
                    'Catatan Guru',
                ],
                'rows' => $dailyRows,
                'col_widths' => [6, 13, 24, 15, 13, 24, 54, 28, 10, 22, 18, 16, 22, 30],
            ],
            [
                'title' => 'Rincian Kegiatan',
                'banner_title' => "RINCIAN PER KEGIATAN HARIAN PKL — {$student->nama} ({$student->nomor_induk})",
                'meta_lines' => [
                    "Kelas: {$student->kelas} | Perusahaan PKL: " . ($student->perusahaan ?? '-') . " | Diunduh pada: {$downloadedAt}",
                ],
                'headings' => [
                    'No',
                    'Tanggal',
                    'Hari & Tanggal',
                    'Kegiatan Ke-',
                    'Jam Mulai',
                    'Jam Selesai',
                    'Kategori Kegiatan',
                    'Uraian Pekerjaan',
                    'Kendala',
                    'Jml Foto',
                    'Pembimbing Perusahaan',
                    'Status Jurnal',
                    'Catatan Guru',
                ],
                'rows' => $activityRows,
                'col_widths' => [6, 13, 24, 13, 11, 12, 24, 52, 28, 10, 22, 16, 30],
            ],
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $sheets
     */
    private function generateXlsx(array $sheets): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'smkpi_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Gagal menginisialisasi arsip OpenXML Excel.');
        }

        $sheetOverrides = '';
        $workbookSheets = '';
        $workbookRels = '';

        foreach ($sheets as $i => $sheet) {
            $num = $i + 1;
            $rId = 'rId' . $num;
            $safeTitle = $this->sanitizeSheetTitle((string) ($sheet['title'] ?? "Sheet{$num}"));

            $sheetOverrides .= sprintf(
                '<Override PartName="/xl/worksheets/sheet%d.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>',
                $num
            );
            $workbookSheets .= sprintf(
                '<sheet name="%s" sheetId="%d" r:id="%s"/>',
                $this->xmlEscape($safeTitle),
                $num,
                $rId
            );
            $workbookRels .= sprintf(
                '<Relationship Id="%s" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet%d.xml"/>',
                $rId,
                $num
            );

            $zip->addFromString("xl/worksheets/sheet{$num}.xml", $this->buildWorksheetXml($sheet));
        }

        $stylesRelId = 'rId' . (count($sheets) + 1);
        $workbookRels .= sprintf(
            '<Relationship Id="%s" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>',
            $stylesRelId
        );

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheetOverrides
            . '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets>'
            . '</workbook>';

        $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRels
            . '</Relationships>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsXml);
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    /**
     * @param array<string, mixed> $sheet
     */
    private function buildWorksheetXml(array $sheet): string
    {
        $colWidths = $sheet['col_widths'] ?? [];
        $headings = $sheet['headings'] ?? [];
        $rows = $sheet['rows'] ?? [];
        $bannerTitle = (string) ($sheet['banner_title'] ?? '');
        $metaLines = $sheet['meta_lines'] ?? [];

        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml .= '<cols>';
            foreach (array_values($colWidths) as $cIdx => $width) {
                $colNum = $cIdx + 1;
                $colsXml .= sprintf('<col min="%d" max="%d" width="%s" customWidth="1"/>', $colNum, $colNum, (float) $width);
            }
            $colsXml .= '</cols>';
        }

        $sheetData = '<sheetData>';
        $rowNum = 1;

        if ($bannerTitle !== '') {
            $sheetData .= sprintf(
                '<row r="%d" ht="24" customHeight="1">%s</row>',
                $rowNum,
                $this->buildCellXml($rowNum, 0, $bannerTitle, 1)
            );
            $rowNum++;
        }

        foreach ($metaLines as $metaLine) {
            $sheetData .= sprintf(
                '<row r="%d" ht="18" customHeight="1">%s</row>',
                $rowNum,
                $this->buildCellXml($rowNum, 0, (string) $metaLine, 2)
            );
            $rowNum++;
        }

        // Blank separator row before table header
        $rowNum++;

        // Table Header Row (style 3)
        if (!empty($headings)) {
            $cells = '';
            foreach (array_values($headings) as $cIdx => $heading) {
                $cells .= $this->buildCellXml($rowNum, $cIdx, (string) $heading, 3);
            }
            $sheetData .= sprintf('<row r="%d" ht="24" customHeight="1">%s</row>', $rowNum, $cells);
            $rowNum++;
        }

        // Data Rows (style 4 for text, style 5 for numeric)
        if (empty($rows)) {
            $sheetData .= sprintf(
                '<row r="%d">%s</row>',
                $rowNum,
                $this->buildCellXml($rowNum, 0, 'Belum ada data tercatat.', 4)
            );
        } else {
            foreach ($rows as $rowValues) {
                $cells = '';
                foreach (array_values($rowValues) as $cIdx => $val) {
                    $styleIdx = (is_int($val) || is_float($val)) ? 5 : 4;
                    $cells .= $this->buildCellXml($rowNum, $cIdx, $val, $styleIdx);
                }
                $sheetData .= sprintf('<row r="%d">%s</row>', $rowNum, $cells);
                $rowNum++;
            }
        }

        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . $sheetData
            . '</worksheet>';
    }

    private function buildCellXml(int $rowNum, int $colIdx, mixed $value, int $styleIdx): string
    {
        $ref = $this->colLetter($colIdx) . $rowNum;

        if (is_int($value) || is_float($value)) {
            return sprintf('<c r="%s" s="%d" t="n"><v>%s</v></c>', $ref, $styleIdx, $value);
        }

        $str = $this->cleanXmlString((string) ($value ?? ''));

        return sprintf(
            '<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>',
            $ref,
            $styleIdx,
            $this->xmlEscape($str)
        );
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF030520"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF030520"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            // 0: default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: Banner Title
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 2: Metadata line
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 3: Table Header (Navy bg, bold white text, centered)
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="center" vertical="center" wrapText="1"/>'
            . '</xf>'
            // 4: Data Text Cell (bordered, top-left, wrapped)
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="left" vertical="top" wrapText="1"/>'
            . '</xf>'
            // 5: Data Numeric Cell (bordered, top-center)
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="center" vertical="top"/>'
            . '</xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function colLetter(int $colIdx): string
    {
        $letter = '';
        $n = $colIdx;
        while ($n >= 0) {
            $letter = chr(($n % 26) + 65) . $letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    private function sanitizeSheetTitle(string $title): string
    {
        $clean = str_replace(['\\', '/', '*', '?', ':', '[', ']'], ' ', trim($title));

        return mb_substr($clean !== '' ? $clean : 'Sheet', 0, 31);
    }

    private function cleanXmlString(string $input): string
    {
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $input);
    }

    private function xmlEscape(string $str): string
    {
        return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
