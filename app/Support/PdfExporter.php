<?php

namespace App\Support;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class PdfExporter
{
    private const PAGE_W = 841.89; // A4 Landscape Width (pt)
    private const PAGE_H = 595.28; // A4 Landscape Height (pt)
    private const MARGIN_X = 34.0;
    private const MARGIN_TOP = 32.0;
    private const MARGIN_BOTTOM = 38.0;

    /** @var array<int, string> */
    private array $pages = [];

    private int $currentPage = -1;

    private float $cursorY = 0.0;

    /** @var array<string, array{data: string, w: int, h: int}> */
    private array $images = [];

    /**
     * Menghasilkan dokumen PDF A4 Landscape untuk Rekapitulasi Data Keseluruhan (Daftar Siswa Bimbingan & Seluruh Jurnal).
     *
     * @param Collection<int, User> $students
     * @param Collection<int, Journal> $journals
     */
    public function buildOverallPdf(User $actor, Collection $students, Collection $journals): string
    {
        $this->resetState();
        $this->prepareLogoImage();

        $this->addPage();
        $this->drawLetterhead('REKAPITULASI KESELURUHAN DATA & JURNAL PKL SISWA BIMBINGAN');

        $approved = $journals->where('status', Journal::STATUS_DISETUJUI_FINAL)->count();
        $waiting = $journals->where('status', Journal::STATUS_MENUNGGU_GURU)->count();
        $revision = $journals->where('status', Journal::STATUS_REVISI_GURU)->count();

        $this->drawInfoGrid([
            ['Guru Pembimbing', $actor->nama . ' (' . $actor->nomor_induk . ')'],
            ['Tanggal Unduh', now()->format('d/m/Y H:i') . ' WIB'],
            ['Jumlah Siswa Bimbingan', $students->count() . ' Siswa'],
            ['Ringkasan Status Jurnal', "Total: {$journals->count()} | Disetujui: {$approved} | Menunggu: {$waiting} | Revisi: {$revision}"],
        ]);

        // Bagian I: Tabel Daftar Siswa Bimbingan
        $this->drawSectionHeading('I. DAFTAR SISWA BIMBINGAN & BIODATA PKL');

        $studentColumns = [
            ['label' => 'No', 'width' => 28.0, 'align' => 'center'],
            ['label' => 'NIS', 'width' => 68.0, 'align' => 'left'],
            ['label' => 'Nama Lengkap Siswa', 'width' => 150.0, 'align' => 'left'],
            ['label' => 'Kelas', 'width' => 72.0, 'align' => 'left'],
            ['label' => 'Perusahaan / Tempat PKL', 'width' => 165.0, 'align' => 'left'],
            ['label' => 'Kontak Siswa (Email & Telp)', 'width' => 155.0, 'align' => 'left'],
            ['label' => 'Progres Jurnal (Tot/Acc/Tgg/Rev)', 'width' => 135.89, 'align' => 'center'],
        ];

        $studentRows = [];
        foreach ($students->values() as $idx => $s) {
            $sj = $s->journals;
            $tot = $sj->count();
            $acc = $sj->where('status', Journal::STATUS_DISETUJUI_FINAL)->count();
            $tgg = $sj->where('status', Journal::STATUS_MENUNGGU_GURU)->count();
            $rev = $sj->where('status', Journal::STATUS_REVISI_GURU)->count();
            $contact = trim(($s->email ?: '-') . "\n" . ($s->no_telepon ?: '-'));

            $studentRows[] = [
                (string) ($idx + 1),
                $s->nomor_induk,
                $s->nama,
                $s->kelas,
                $s->perusahaan ?: '-',
                $contact,
                "{$tot} Jurnal ({$acc} / {$tgg} / {$rev})",
            ];
        }

        $this->drawTable($studentColumns, $studentRows, 'Belum ada siswa bimbingan terdaftar.');

        $this->cursorY -= 12.0;
        if ($this->cursorY < self::MARGIN_BOTTOM + 90.0) {
            $this->addPage();
        }

        // Bagian II: Tabel Seluruh Jurnal Harian Siswa
        $this->drawSectionHeading('II. DATA KESELURUHAN JURNAL HARIAN PKL SISWA');

        $journalColumns = [
            ['label' => 'No', 'width' => 26.0, 'align' => 'center'],
            ['label' => 'Tanggal & Jam', 'width' => 76.0, 'align' => 'left'],
            ['label' => 'Siswa & Kelas', 'width' => 126.0, 'align' => 'left'],
            ['label' => 'Perusahaan PKL', 'width' => 120.0, 'align' => 'left'],
            ['label' => 'Rincian Kegiatan Harian & Kendala', 'width' => 255.89, 'align' => 'left'],
            ['label' => 'Pemdis', 'width' => 82.0, 'align' => 'left'],
            ['label' => 'Status & Catatan Guru', 'width' => 88.0, 'align' => 'left'],
        ];

        $journalRows = [];
        foreach ($journals->values() as $idx => $j) {
            $acts = $j->current_activities;
            $lines = [];
            foreach ($acts as $act) {
                $item = "#{$act->urutan} [{$act->jam_mulai}-{$act->jam_selesai}] {$act->kategori} - Uraian Kegiatan: {$act->uraian}";
                if ($act->kendala) {
                    $item .= " (Kendala: {$act->kendala})";
                }
                $lines[] = $item;
            }

            $statusCell = $j->status_label;
            if ($j->guru_note) {
                $statusCell .= "\nCatatan: {$j->guru_note}";
            }

            $sigKey = $this->prepareSignatureImage($j);
            $pemdisCell = [
                'text' => $j->pemdis_name . "\n" . ($j->signed_at ? $j->signed_at->format('d/m/y H:i') : '-'),
                'image' => $sigKey,
            ];

            $journalRows[] = [
                (string) ($idx + 1),
                $j->tanggal->format('d/m/Y') . "\n" . $j->jam_mulai . '-' . $j->jam_selesai . "\n(" . $acts->count() . ' keg, ' . $j->total_photos_count . ' foto)',
                $j->nama_siswa . "\nNIS: " . $j->nomor_induk . "\n" . $j->kelas,
                $j->perusahaan,
                !empty($lines) ? implode("\n", $lines) : $j->uraian,
                $pemdisCell,
                $statusCell,
            ];
        }

        $this->drawTable($journalColumns, $journalRows, 'Belum ada data jurnal aktif siswa.');
        $this->drawSignatureFooter(null, $actor->nama);

        return $this->compilePdfDocument();
    }

    /**
     * Menghasilkan dokumen PDF A4 Landscape khusus Biodata & Rekap Jurnal satu Siswa Bimbingan.
     *
     * @param Collection<int, Journal> $journals
     */
    public function buildStudentPdf(User $actor, User $student, Collection $journals): string
    {
        $this->resetState();
        $this->prepareLogoImage();

        $this->addPage();
        $this->drawLetterhead('PROFIL DATA SISWA & REKAPITULASI JURNAL KEGIATAN PKL');

        $approved = $journals->where('status', Journal::STATUS_DISETUJUI_FINAL)->count();
        $waiting = $journals->where('status', Journal::STATUS_MENUNGGU_GURU)->count();
        $revision = $journals->where('status', Journal::STATUS_REVISI_GURU)->count();
        $guruName = $student->guruPembimbing?->nama ?? ($actor->isGuru() ? $actor->nama : '-');

        $this->drawInfoGrid([
            ['Nama Lengkap Siswa', $student->nama],
            ['NIS / Nomor Induk', $student->nomor_induk . ' (Kode: ' . $student->kode_user . ')'],
            ['Kelas / Program', $student->kelas],
            ['Perusahaan / Instansi PKL', $student->perusahaan ?: '-'],
            ['Email Siswa', $student->email ?: 'Belum diatur'],
            ['No. Telepon Siswa', $student->no_telepon ?: 'Belum diatur'],
            ['Guru Pembimbing', $guruName],
            ['Rekap Status Jurnal', "Total: {$journals->count()} | Disetujui: {$approved} | Menunggu: {$waiting} | Revisi: {$revision}"],
        ]);

        $this->drawSectionHeading('DAFTAR JURNAL KEGIATAN HARIAN PKL SISWA');

        $columns = [
            ['label' => 'No', 'width' => 28.0, 'align' => 'center'],
            ['label' => 'Hari & Tanggal', 'width' => 98.0, 'align' => 'left'],
            ['label' => 'Jam Kerja', 'width' => 64.0, 'align' => 'center'],
            ['label' => 'Rincian Kegiatan Harian & Kendala Pekerjaan', 'width' => 355.89, 'align' => 'left'],
            ['label' => 'Foto', 'width' => 42.0, 'align' => 'center'],
            ['label' => 'Pengesahan Pemdis', 'width' => 92.0, 'align' => 'left'],
            ['label' => 'Validasi Guru', 'width' => 94.0, 'align' => 'left'],
        ];

        $rows = [];
        foreach ($journals->values() as $idx => $j) {
            $acts = $j->current_activities;
            $lines = [];
            foreach ($acts as $act) {
                $item = "#{$act->urutan} [{$act->jam_mulai}-{$act->jam_selesai}] {$act->kategori}\nUraian Kegiatan: {$act->uraian}";
                if ($act->kendala) {
                    $item .= "\nKendala: {$act->kendala}";
                }
                $lines[] = $item;
            }

            $valText = $j->status_label;
            if ($j->status === Journal::STATUS_DISETUJUI_FINAL && $j->guru_approved_by) {
                $valText .= "\nOleh: {$j->guru_approved_by}";
            }
            if ($j->guru_note) {
                $valText .= "\nCatatan: {$j->guru_note}";
            }

            $sigKey = $this->prepareSignatureImage($j);
            $pemdisCell = [
                'text' => $j->pemdis_name . "\nTTD: " . ($j->signed_at ? $j->signed_at->format('d/m/y H:i') : '-'),
                'image' => $sigKey,
            ];

            $rows[] = [
                (string) ($idx + 1),
                $j->formatted_hari_tanggal,
                "{$j->jam_mulai} - {$j->jam_selesai}\n({$acts->count()} keg)",
                !empty($lines) ? implode("\n\n", $lines) : $j->uraian,
                $j->total_photos_count . ' Foto',
                $pemdisCell,
                $valText,
            ];
        }

        $latestPemdis = $journals->first()?->pemdis_name ?: '_______________________';
        $this->drawTable($columns, $rows, 'Siswa ini belum memiliki catatan jurnal PKL aktif.');
        $this->drawSignatureFooter($latestPemdis, $guruName);

        return $this->compilePdfDocument();
    }

    private function resetState(): void
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->cursorY = 0.0;
        $this->images = [];
    }

    private function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->cursorY = self::PAGE_H - self::MARGIN_TOP;
    }

    private function appendCmd(string $cmd): void
    {
        $this->pages[$this->currentPage] .= $cmd . "\n";
    }

    private function prepareLogoImage(): void
    {
        if (!function_exists('imagecreatefrompng') || !function_exists('imagecreatetruecolor')) {
            return;
        }

        $logoPath = public_path('images/logo-smkpi.png');
        if (!is_file($logoPath)) {
            return;
        }

        $src = @imagecreatefrompng($logoPath);
        if ($src === false) {
            return;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $canvas = imagecreatetruecolor(120, 120);
        $navy = imagecolorallocate($canvas, 3, 5, 32);
        imagefilledrectangle($canvas, 0, 0, 119, 119, $navy);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $src, 10, 10, 0, 0, 100, 100, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 90);
        $jpegBytes = (string) ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        if ($jpegBytes !== '') {
            $this->images['ImLogo'] = [
                'data' => $jpegBytes,
                'w' => 120,
                'h' => 120,
            ];
        }
    }

    private function prepareSignatureImage(Journal $journal): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return null;
        }

        $key = 'ImSig' . $journal->id;
        if (isset($this->images[$key])) {
            return $key;
        }

        $raw = trim((string) $journal->signature_data);
        if ($raw === '') {
            return null;
        }

        $src = false;
        if (str_starts_with($raw, 'data:image/png;base64,') || str_starts_with($raw, 'data:image/jpeg;base64,')) {
            $commaPos = strpos($raw, ',');
            $bin = $commaPos !== false ? base64_decode(substr($raw, $commaPos + 1), true) : false;
            if ($bin !== false && $bin !== '' && function_exists('imagecreatefromstring')) {
                $src = @imagecreatefromstring($bin);
            }
        } elseif (!str_starts_with($raw, 'data:image/') && Storage::disk('public')->exists($raw)) {
            $bin = Storage::disk('public')->get($raw);
            if ($bin && function_exists('imagecreatefromstring')) {
                $src = @imagecreatefromstring($bin);
            }
        } elseif (str_starts_with($raw, 'data:image/svg+xml;base64,')) {
            // Render simple SVG stroke signature onto GD canvas for seeded demo data
            $svgXml = (string) base64_decode(substr($raw, strlen('data:image/svg+xml;base64,')), true);
            $canvas = imagecreatetruecolor(180, 76);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            $border = imagecolorallocate($canvas, 203, 213, 225);
            $ink = imagecolorallocate($canvas, 15, 23, 42);
            imagefilledrectangle($canvas, 0, 0, 179, 75, $white);
            imagerectangle($canvas, 0, 0, 179, 75, $border);
            imagesetthickness($canvas, 2);

            if (preg_match_all('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)/', $svgXml, $pts, PREG_SET_ORDER) && count($pts) >= 2) {
                $prevX = (int) round(((float) $pts[0][1]) * 0.44);
                $prevY = (int) round(((float) $pts[0][2]) * 0.42);
                foreach (array_slice($pts, 1) as $pt) {
                    $nx = max(4, min(175, (int) round(((float) $pt[1]) * 0.44)));
                    $ny = max(4, min(71, (int) round(((float) $pt[2]) * 0.42)));
                    imageline($canvas, $prevX, $prevY, $nx, $ny, $ink);
                    $prevX = $nx;
                    $prevY = $ny;
                }
            }

            ob_start();
            imagejpeg($canvas, null, 88);
            $jpeg = (string) ob_get_clean();
            imagedestroy($canvas);

            if ($jpeg !== '') {
                $this->images[$key] = ['data' => $jpeg, 'w' => 180, 'h' => 76];

                return $key;
            }

            return null;
        }

        if ($src === false) {
            return null;
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        $canvas = imagecreatetruecolor(180, 76);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $border = imagecolorallocate($canvas, 203, 213, 225);
        imagefilledrectangle($canvas, 0, 0, 179, 75, $white);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $src, 4, 4, 0, 0, 172, 68, $sw, $sh);
        imagerectangle($canvas, 0, 0, 179, 75, $border);

        ob_start();
        imagejpeg($canvas, null, 88);
        $jpeg = (string) ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        if ($jpeg === '') {
            return null;
        }

        $this->images[$key] = ['data' => $jpeg, 'w' => 180, 'h' => 76];

        return $key;
    }

    private function drawLetterhead(string $docTitle): void
    {
        $leftX = self::MARGIN_X;
        $rightX = self::PAGE_W - self::MARGIN_X;
        $topY = $this->cursorY;

        if (isset($this->images['ImLogo'])) {
            $logoSize = 44.0;
            $logoY = $topY - $logoSize;
            $this->appendCmd(sprintf('q %.2f 0 0 %.2f %.2f %.2f cm /ImLogo Do Q', $logoSize, $logoSize, $leftX, $logoY));
        }

        $centerX = self::PAGE_W / 2.0;
        $this->drawCenteredText($centerX, $topY - 13.0, 'SMK PRAKARYA INTERNASIONAL BANDUNG', 'F2', 13.5, [0.012, 0.020, 0.125]);
        $this->drawCenteredText($centerX, $topY - 28.0, $docTitle, 'F2', 10.5, [0.06, 0.09, 0.16]);
        $this->drawCenteredText($centerX, $topY - 41.0, 'Jl. Inhoftank No. 46-146, Pelindung Hewan, Kec. Astanaanyar, Kota Bandung, Jawa Barat 40243', 'F1', 8.5, [0.28, 0.33, 0.41]);

        $lineY = $topY - 50.0;
        $this->appendCmd(sprintf('0.012 0.020 0.125 RG 1.8 w %.2f %.2f m %.2f %.2f l S', $leftX, $lineY, $rightX, $lineY));
        $this->appendCmd(sprintf('1.000 0.796 0.090 RG 0.9 w %.2f %.2f m %.2f %.2f l S', $leftX, $lineY - 2.6, $rightX, $lineY - 2.6));

        $this->cursorY = $lineY - 12.0;
    }

    /**
     * @param array<int, array{0: string, 1: string}> $pairs
     */
    private function drawInfoGrid(array $pairs): void
    {
        $leftX = self::MARGIN_X;
        $usableW = self::PAGE_W - (2 * self::MARGIN_X);
        $colW = $usableW / 2.0;
        $rowsCount = (int) ceil(count($pairs) / 2);
        $rowH = 14.5;
        $boxH = ($rowsCount * $rowH) + 10.0;
        $boxBottom = $this->cursorY - $boxH;

        $this->appendCmd(sprintf(
            '0.965 0.973 0.988 rg 0.796 0.835 0.882 RG 0.7 w %.2f %.2f %.2f %.2f re B',
            $leftX,
            $boxBottom,
            $usableW,
            $boxH
        ));

        foreach ($pairs as $idx => [$label, $value]) {
            $r = intdiv($idx, 2);
            $c = $idx % 2;
            $x = $leftX + 10.0 + ($c * $colW);
            $y = $this->cursorY - 14.0 - ($r * $rowH);

            $this->drawText($x, $y, $label . ':', 'F2', 8.5, [0.12, 0.16, 0.23]);
            $valTrunc = mb_strimwidth($value, 0, 62, '...');
            $this->drawText($x + 115.0, $y, $valTrunc, 'F1', 8.5, [0.06, 0.09, 0.16]);
        }

        $this->cursorY = $boxBottom - 12.0;
    }

    private function drawSectionHeading(string $heading): void
    {
        if ($this->cursorY < self::MARGIN_BOTTOM + 65.0) {
            $this->addPage();
        }
        $this->drawText(self::MARGIN_X, $this->cursorY - 10.0, $heading, 'F2', 9.5, [0.012, 0.020, 0.125]);
        $this->cursorY -= 16.0;
    }

    /**
     * @param array<int, array{label: string, width: float, align: string}> $columns
     * @param array<int, array<int, string|array{text: string, image: string|null}>> $rows
     */
    private function drawTable(array $columns, array $rows, string $emptyText): void
    {
        $fontSize = 8.0;
        $lineH = 10.5;
        $padX = 4.5;
        $padY = 4.5;
        $sigThumbH = 26.0;
        $sigThumbW = 62.0;

        $this->drawTableHeaderRow($columns);

        if (empty($rows)) {
            $totalW = array_sum(array_column($columns, 'width'));
            $rowH = 22.0;
            $bottomY = $this->cursorY - $rowH;
            $this->appendCmd(sprintf(
                '1 1 1 rg 0.78 0.82 0.87 RG 0.5 w %.2f %.2f %.2f %.2f re B',
                self::MARGIN_X,
                $bottomY,
                $totalW,
                $rowH
            ));
            $this->drawCenteredText(self::MARGIN_X + ($totalW / 2.0), $this->cursorY - 14.0, $emptyText, 'F3', 8.5, [0.39, 0.45, 0.55]);
            $this->cursorY = $bottomY;

            return;
        }

        foreach ($rows as $rIdx => $rowCells) {
            $wrappedPerCol = [];
            $cellImages = [];
            $maxCellH = $lineH + (2 * $padY);

            foreach ($columns as $cIdx => $col) {
                $rawCell = $rowCells[$cIdx] ?? '';
                if (is_array($rawCell)) {
                    $cellText = (string) ($rawCell['text'] ?? '');
                    $imgKey = $rawCell['image'] ?? null;
                } else {
                    $cellText = (string) $rawCell;
                    $imgKey = null;
                }

                $lines = $this->wrapText($cellText, $col['width'] - (2 * $padX), $fontSize);
                $wrappedPerCol[$cIdx] = $lines;
                $cellImages[$cIdx] = ($imgKey && isset($this->images[$imgKey])) ? $imgKey : null;

                $neededH = (count($lines) * $lineH) + (2 * $padY) + ($cellImages[$cIdx] ? ($sigThumbH + 4.0) : 0.0);
                if ($neededH > $maxCellH) {
                    $maxCellH = $neededH;
                }
            }

            $rowH = $maxCellH;

            if ($this->cursorY - $rowH < self::MARGIN_BOTTOM) {
                $this->addPage();
                $this->drawTableHeaderRow($columns);
            }

            $topY = $this->cursorY;
            $bottomY = $topY - $rowH;
            $curX = self::MARGIN_X;
            $isOdd = ($rIdx % 2 === 1);

            foreach ($columns as $cIdx => $col) {
                $w = $col['width'];
                if ($isOdd) {
                    $this->appendCmd(sprintf('0.980 0.984 0.992 rg %.2f %.2f %.2f %.2f re f', $curX, $bottomY, $w, $rowH));
                }
                $this->appendCmd(sprintf('0.78 0.82 0.87 RG 0.5 w %.2f %.2f %.2f %.2f re S', $curX, $bottomY, $w, $rowH));

                $textStartTop = $topY - $padY;
                $imgKey = $cellImages[$cIdx];
                if ($imgKey !== null) {
                    $drawW = min($sigThumbW, $w - (2 * $padX));
                    $imgX = $curX + $padX;
                    $imgY = $topY - $padY - $sigThumbH;
                    $this->appendCmd(sprintf('q %.2f 0 0 %.2f %.2f %.2f cm /%s Do Q', $drawW, $sigThumbH, $imgX, $imgY, $imgKey));
                    $textStartTop -= ($sigThumbH + 3.5);
                }

                $lines = $wrappedPerCol[$cIdx];
                foreach ($lines as $lIdx => $ln) {
                    $textY = $textStartTop - 7.5 - ($lIdx * $lineH);
                    if ($col['align'] === 'center') {
                        $this->drawCenteredText($curX + ($w / 2.0), $textY, $ln, 'F1', $fontSize, [0.06, 0.09, 0.16]);
                    } else {
                        $this->drawText($curX + $padX, $textY, $ln, 'F1', $fontSize, [0.06, 0.09, 0.16]);
                    }
                }

                $curX += $w;
            }

            $this->cursorY = $bottomY;
        }
    }

    /**
     * @param array<int, array{label: string, width: float, align: string}> $columns
     */
    private function drawTableHeaderRow(array $columns): void
    {
        $hdrH = 22.0;
        if ($this->cursorY - $hdrH < self::MARGIN_BOTTOM) {
            $this->addPage();
        }

        $topY = $this->cursorY;
        $bottomY = $topY - $hdrH;
        $curX = self::MARGIN_X;

        foreach ($columns as $col) {
            $w = $col['width'];
            $this->appendCmd(sprintf(
                '0.012 0.020 0.125 rg 0.35 0.40 0.50 RG 0.5 w %.2f %.2f %.2f %.2f re B',
                $curX,
                $bottomY,
                $w,
                $hdrH
            ));
            $this->drawCenteredText($curX + ($w / 2.0), $topY - 14.0, $col['label'], 'F2', 8.0, [1.0, 1.0, 1.0]);
            $curX += $w;
        }

        $this->cursorY = $bottomY;
    }

    private function drawSignatureFooter(?string $pemdisName, string $guruName): void
    {
        $neededH = 86.0;
        if ($this->cursorY - $neededH < self::MARGIN_BOTTOM) {
            $this->addPage();
        }

        $topY = $this->cursorY - 16.0;
        $rightColCenter = self::PAGE_W - self::MARGIN_X - 130.0;

        if ($pemdisName !== null) {
            $leftColCenter = self::MARGIN_X + 130.0;
            $this->drawCenteredText($leftColCenter, $topY, 'Mengetahui,', 'F1', 8.5, [0.12, 0.16, 0.23]);
            $this->drawCenteredText($leftColCenter, $topY - 12.0, 'Pembimbing Perusahaan (Pemdis)', 'F2', 8.5, [0.06, 0.09, 0.16]);
            $this->drawCenteredText($leftColCenter, $topY - 56.0, '( ' . $pemdisName . ' )', 'F2', 8.5, [0.06, 0.09, 0.16]);
        }

        $this->drawCenteredText($rightColCenter, $topY, 'Bandung, ' . now()->format('d/m/Y'), 'F1', 8.5, [0.12, 0.16, 0.23]);
        $this->drawCenteredText($rightColCenter, $topY - 12.0, 'Guru Pembimbing PKL', 'F2', 8.5, [0.06, 0.09, 0.16]);
        $this->drawCenteredText($rightColCenter, $topY - 56.0, '( ' . $guruName . ' )', 'F2', 8.5, [0.06, 0.09, 0.16]);

        $this->cursorY = $topY - 68.0;
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb
     */
    private function drawText(float $x, float $y, string $text, string $fontKey, float $size, array $rgb): void
    {
        $encoded = $this->encodePdfText($text);
        $this->appendCmd(sprintf(
            'BT /%s %.2f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET',
            $fontKey,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $encoded
        ));
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb
     */
    private function drawCenteredText(float $centerX, float $y, string $text, string $fontKey, float $size, array $rgb): void
    {
        $approxW = $this->estimateTextWidth($text, $size, $fontKey === 'F2');
        $this->drawText(max(self::MARGIN_X, $centerX - ($approxW / 2.0)), $y, $text, $fontKey, $size, $rgb);
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, float $maxWidthPt, float $fontSize): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($normalized === '') {
            return ['-'];
        }

        $paragraphs = explode("\n", $normalized);
        $lines = [];
        $maxChars = max(6, (int) floor($maxWidthPt / ($fontSize * 0.49)));

        foreach ($paragraphs as $para) {
            $trimmed = trim($para);
            if ($trimmed === '') {
                $lines[] = '';
                continue;
            }

            $words = preg_split('/\s+/u', $trimmed) ?: [];
            $current = '';

            foreach ($words as $word) {
                while (mb_strlen($word) > $maxChars) {
                    if ($current !== '') {
                        $lines[] = $current;
                        $current = '';
                    }
                    $lines[] = mb_substr($word, 0, $maxChars);
                    $word = mb_substr($word, $maxChars);
                }

                $candidate = $current === '' ? $word : ($current . ' ' . $word);
                if (mb_strlen($candidate) <= $maxChars) {
                    $current = $candidate;
                } else {
                    if ($current !== '') {
                        $lines[] = $current;
                    }
                    $current = $word;
                }
            }

            if ($current !== '') {
                $lines[] = $current;
            }
        }

        return !empty($lines) ? $lines : ['-'];
    }

    private function estimateTextWidth(string $text, float $fontSize, bool $bold = false): float
    {
        $factor = $bold ? 0.53 : 0.48;

        return mb_strlen($text) * $fontSize * $factor;
    }

    private function encodePdfText(string $utf8): string
    {
        $clean = str_replace(
            ["\u{2013}", "\u{2014}", "\u{2022}", "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}"],
            ['-', '-', '*', '"', '"', "'", "'"],
            $utf8
        );
        $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', ' ', $clean);

        $win = function_exists('iconv')
            ? @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean)
            : false;

        if ($win === false) {
            $win = mb_convert_encoding($clean, 'ISO-8859-1', 'UTF-8');
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $win);
    }

    private function compilePdfDocument(): string
    {
        $totalPages = count($this->pages);
        for ($i = 0; $i < $totalPages; $i++) {
            $footerLabel = sprintf(
                'Portal Jurnal PKL SMK Prakarya Internasional Bandung  |  Halaman %d dari %d',
                $i + 1,
                $totalPages
            );
            $encoded = $this->encodePdfText($footerLabel);
            $this->pages[$i] .= sprintf(
                "0.82 0.85 0.90 RG 0.5 w %.2f 26.00 m %.2f 26.00 l S\nBT /F1 7.50 Tf 0.40 0.45 0.53 rg %.2f 15.50 Td (%s) Tj ET\n",
                self::MARGIN_X,
                self::PAGE_W - self::MARGIN_X,
                self::MARGIN_X,
                $encoded
            );
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3..5: Fonts
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        $nextObjId = 6;
        $xObjectRefs = [];
        foreach ($this->images as $name => $img) {
            $objId = $nextObjId++;
            $len = strlen($img['data']);
            $objects[$objId] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $img['w'],
                $img['h'],
                $len,
                $img['data']
            );
            $xObjectRefs[] = sprintf('/%s %d 0 R', $name, $objId);
        }

        $xObjectDict = !empty($xObjectRefs) ? ' /XObject << ' . implode(' ', $xObjectRefs) . ' >>' : '';
        $resourcesDict = '<< /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >>' . $xObjectDict . ' >>';

        $pageKids = [];
        foreach ($this->pages as $streamContent) {
            $contentObjId = $nextObjId++;
            $pageObjId = $nextObjId++;

            $compressed = function_exists('gzcompress') ? gzcompress($streamContent) : false;
            if ($compressed !== false) {
                $objects[$contentObjId] = sprintf(
                    "<< /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                    strlen($compressed),
                    $compressed
                );
            } else {
                $objects[$contentObjId] = sprintf(
                    "<< /Length %d >>\nstream\n%s\nendstream",
                    strlen($streamContent),
                    $streamContent
                );
            }

            $objects[$pageObjId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources %s /Contents %d 0 R >>',
                self::PAGE_W,
                self::PAGE_H,
                $resourcesDict,
                $contentObjId
            );
            $pageKids[] = "{$pageObjId} 0 R";
        }

        $objects[2] = sprintf('<< /Type /Pages /Kids [ %s ] /Count %d >>', implode(' ', $pageKids), count($pageKids));
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        $maxId = max(array_keys($objects));

        for ($id = 1; $id <= $maxId; $id++) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$objects[$id]}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $totalObjs = $maxId + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
