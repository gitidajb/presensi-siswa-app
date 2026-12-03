<?php

namespace App\Services\Std;

use App\Helpers\ResponderHelper;
use App\Models\Core\CardTemplate;
use App\Models\Core\FontLibrary;
use App\Models\Std\Student;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;
use ZipArchive;

class StudentCardServices
{
    use ResponderHelper;

    protected $modelStudent;
    protected $modelTemplate;
    protected $fontLibrary;
    protected $fontsCache = null;

    /** Cache data-URI gambar per request (foto default tidak dibaca ulang tiap siswa) */
    private array $imageCache = [];

    /** CSS @font-face per kombinasi font yang dipakai template (key = md5 isi template) */
    private array $fontCssCache = [];

    /** Isi file font (base64) per path, supaya tidak dibaca & di-encode ulang */
    private array $fontDataCache = [];

    /** Skala render terakhir yang berhasil mencapai MIN_IMAGE_BYTES, per template+sisi+format */
    private array $scaleHint = [];

    /** Ukuran kartu CR80 (mm) */
    private const CARD_WIDTH_MM  = 85.6;
    private const CARD_HEIGHT_MM = 53.98;

    /** Tata letak kertas */
    private const PAGE_MARGIN_MM = 5;
    private const CARD_GAP_MM    = 2;

    /** Batas jumlah siswa per cetak (semua format) */
    public const MAX_STUDENTS = 5;

    /**
     * Resolusi gambar PNG/JPG, dinyatakan sebagai skala dari CSS 96 DPI.
     * BASE_SCALE 10 = kartu 324 x 204 px (CSS) menjadi 3240 x 2040 px (~960 DPI), rasio tetap.
     * Skala dipilih kelipatan 0.25 supaya ukuran selalu piksel BULAT (pecahan membuat
     * tepi huruf di-resample => blur). Kalau file < MIN_IMAGE_BYTES, kartu dirender ulang
     * di skala lebih tinggi sampai MAX_SCALE (batas Chrome 16384 px per sisi).
     */
    private const BASE_SCALE      = 10.0;
    private const MAX_SCALE       = 20.0; // 324 x 20 = 6480 px, jauh di bawah batas Chrome 16384 px
    private const MIN_IMAGE_BYTES = 2 * 1024 * 1024; // minimal 2 MB per gambar
    private const MAX_PASSES      = 4;

    /**
     * Jaring pengaman terakhir: kalau desain sangat sederhana sehingga pada MAX_SCALE
     * file masih < 2 MB, tambahkan blok metadata kosong (PNG: chunk tEXt, JPG: segmen COM).
     * Piksel TIDAK berubah dan tidak ada tambahan kualitas; hanya ukuran file yang mencapai
     * batas minimal. Set false kalau tidak mau ada padding (hanya muncul peringatan di log).
     */
    private const PAD_TO_MIN = true;

    /** Skala hasil kalibrasi disimpan di cache supaya cetak berikutnya cukup 1x render */
    private const SCALE_HINT_DAYS = 30;

    /**
     * Hasil cetak TIDAK disimpan permanen: dibuat di folder sementara non-publik dan dihapus
     * segera setelah dikirim ke browser. Angka ini hanya jaring pengaman untuk sisa file
     * (mis. unduhan dibatalkan di tengah jalan): dibersihkan kalau umurnya lebih dari N menit.
     */
    private const ORPHAN_TTL_MINUTES = 60;

    /** Satu-satunya sumber data ukuran kertas (dipakai dropdown, layout, dan PDF) */
    private const PAPER_SIZES = [
        // Halaman = tepat 1 kartu (depan = hal. 1, belakang = hal. 2): untuk percetakan kartu / printer kartu
        'CR80'    => ['label' => 'Ukuran kartu CR80 (85.6 x 53.98 mm), 1 kartu per halaman', 'width' => 85.6, 'height' => 53.98, 'margin' => 0, 'gap' => 0, 'trim' => 0.1],
        'A4'      => ['label' => 'A4 (210 x 297 mm)',       'width' => 210,   'height' => 297],
        'A3'      => ['label' => 'A3 (297 x 420 mm)',       'width' => 297,   'height' => 420],
        'A5'      => ['label' => 'A5 (148 x 210 mm)',       'width' => 148,   'height' => 210],
        'A6'      => ['label' => 'A6 (105 x 148 mm)',       'width' => 105,   'height' => 148],
        'Letter'  => ['label' => 'Letter (215.9 x 279.4 mm)', 'width' => 215.9, 'height' => 279.4],
        'Legal'   => ['label' => 'Legal (215.9 x 355.6 mm)',  'width' => 215.9, 'height' => 355.6],
        'Tabloid' => ['label' => 'Tabloid (279.4 x 431.8 mm)', 'width' => 279.4, 'height' => 431.8],
    ];

    public function __construct()
    {
        $this->modelStudent  = new Student();
        $this->modelTemplate = new CardTemplate();
        $this->fontLibrary   = new FontLibrary();
    }

    public function templates()
    {
        return $this->modelTemplate->where('is_active', true)->get();
    }

    public function paperTypes(): array
    {
        return array_map(fn ($p) => $p['label'], self::PAPER_SIZES);
    }

    public function fileTypes(): array
    {
        return [
            'pdf'   => 'PDF',
            'image' => 'Gambar PNG (ZIP)',
            'jpg'   => 'Gambar JPG (ZIP)',
        ];
    }

    /**
     * Daftar siswa berdasarkan kelas
     */
    public function studentsByClass($classId)
    {
        if (!$classId) {
            return $this->responseFailed('Class id is required', 422);
        }

        $data = $this->modelStudent
            ->whereHas('classRoomLatest', fn ($q) => $q->where('class_id', $classId))
            ->where('status', '!=', 'Lulus')
            ->with('classRoomLatest.class')
            ->orderBy('name', 'asc')
            ->get();

        return $this->responseSuccess(200, 'Success', $data);
    }

    public function fonts()
    {
        return $this->fontsCache ??= $this->fontLibrary->all();
    }

    /**
     * @font-face dengan font ditanam sebagai data URI.
     * Browsershot::html() tidak bisa memuat font dari path filesystem, sehingga
     * tanpa ini teks memakai font cadangan (lebar berbeda => posisi bergeser).
     */
    private function fontFaceCss(string $usedIn = ''): string
    {
        $key = md5($usedIn);
        if (isset($this->fontCssCache[$key])) {
            return $this->fontCssCache[$key];
        }

        $mimes   = ['ttf' => 'font/ttf', 'otf' => 'font/otf', 'woff' => 'font/woff', 'woff2' => 'font/woff2'];
        $formats = ['ttf' => 'truetype', 'otf' => 'opentype', 'woff' => 'woff', 'woff2' => 'woff2'];
        $css     = '';

        foreach ($this->fonts() as $font) {
            $family = (string) $font->font_family;

            // Hanya tanam font yang benar-benar dipakai template: HTML jauh lebih kecil,
            // Chrome lebih cepat start (sebelumnya SEMUA font library ikut di setiap render)
            if ($usedIn !== '' && $family !== '' && stripos($usedIn, $family) === false) {
                continue;
            }

            $path = storage_path('app/public/' . $font->file_path);
            if (!is_file($path)) {
                Log::warning('Font file not found: ' . $path);
                continue;
            }

            $ext   = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $b64   = $this->fontDataCache[$path] ??= base64_encode(file_get_contents($path));
            $css  .= "@font-face{font-family:'" . addslashes($family) . "';font-style:normal;font-weight:normal;"
                . "src:url('data:" . ($mimes[$ext] ?? 'font/ttf') . ';base64,' . $b64 . "') "
                . "format('" . ($formats[$ext] ?? 'truetype') . "');}\n";
        }

        return $this->fontCssCache[$key] = $css;
    }

    /**
     * Preview template dengan data siswa contoh (PDF A4).
     * Sebelumnya memanggil print() dengan argumen yang salah sehingga selalu gagal.
     */
    public function preview($id)
    {
        try {
            $template = $this->modelTemplate->find($id);
            if (!$template) {
                throw new DomainException('Template tidak ditemukan.');
            }

            $sample = (new Student())->forceFill([
                'name'           => 'Nama Siswa Contoh',
                'student_number' => '1234567890',
                'address'        => 'Alamat contoh',
                'place_of_birth' => 'Surabaya',
                'date_of_birth'  => '2010-01-01',
                'phone_number'   => '081234567890',
            ]);
            $sample->setRelation('classRoomLatest', null);
            $sample->setRelation('jurusan', (new \App\Models\Ppdb\Jurusan())->forceFill([
                'name' => 'Teknik Komputer dan Jaringan',
                'code' => 'TKJ',
            ]));

            return $this->generatePdfFile(collect([$sample]), $template, 'A4');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    /**
     * Preview kartu 1 siswa untuk modal detail siswa (tanpa Chrome headless).
     * Mengembalikan dokumen HTML utuh per sisi (depan/belakang) untuk ditampilkan di <iframe srcdoc>,
     * memakai view & renderer yang sama dengan hasil download sehingga tampilannya identik.
     */
    public function previewCard($studentId, $templateId = null): array
    {
        $templates = $this->templates();
        $template  = $templateId ? $templates->firstWhere('id', (int) $templateId) : $templates->first();
        if (!$template) {
            throw new DomainException('Belum ada template kartu aktif.');
        }

        $student = $this->getStudents([$studentId])->first();
        if (!$student) {
            throw new DomainException('Data siswa tidak ditemukan.');
        }

        $ctx  = $this->buildContext($template);
        $data = $this->buildReplacements($student, $ctx);
        $side = fn ($content) => filled($content)
            ? $this->generateSingleCardHtml($this->renderStudentCard($data, $content), $ctx['font_css'])
            : null;

        return [
            'template_id' => $template->id,
            'templates'   => $templates->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values()->all(),
            'width_mm'    => self::CARD_WIDTH_MM,
            'height_mm'   => self::CARD_HEIGHT_MM,
            'front'       => $side($template->content_front),
            'back'        => $side($template->content_back),
        ];
    }

    private function getStudents(array $studentIds)
    {
        // Eager load hanya yang benar-benar dipakai template
        return $this->modelStudent
            ->with(['classRoomLatest.class', 'jurusan'])
            ->whereIn('id', $studentIds)
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Entry point cetak. Melempar DomainException untuk kesalahan yang aman
     * ditampilkan ke user, dan Throwable biasa untuk error sistem.
     */
    public function print($request): array
    {
        // Validasi paling awal, sebelum query apa pun
        $studentIds = array_values(array_unique((array) $request->student_ids));
        $isPdf      = $request->file_type === 'pdf';

        if (count($studentIds) > self::MAX_STUDENTS) {
            throw new DomainException('Maksimal ' . self::MAX_STUDENTS . ' siswa per cetak.');
        }

        $template = $this->modelTemplate->find($request->template_id);
        if (!$template) {
            throw new DomainException('Template tidak ditemukan.');
        }

        $students = $this->getStudents($studentIds);
        if ($students->isEmpty()) {
            throw new DomainException('Data siswa tidak ditemukan.');
        }

        // Generate kartu bisa lama & berat (Chrome headless)
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $this->cleanupOldExports();

        return $isPdf
            ? $this->generatePdfFile($students, $template, $request->paper_type ?: 'A4')
            : $this->generateImagesFile($students, $template, $request->file_type === 'jpg' ? 'jpg' : 'png');
    }

    /* ------------------------------------------------------------------
     |  IMAGE (ZIP of PNG)
     | ------------------------------------------------------------------ */

    public function generateImagesFile($students, $template, string $format = 'png'): array
    {
        // Nama unduhan untuk user; nama di disk acak & non-publik
        $zipFilename = 'kartu-siswa-' . $format . '-' . date('Ymd-His') . '.zip';
        $zipFullPath = $this->exportDir() . '/' . Str::uuid() . '.zip';

        $workDir = storage_path('app/temp-student-cards/' . Str::uuid());
        File::ensureDirectoryExists($workDir);

        try {
            $ctx    = $this->buildContext($template);
            $images = [];
            $used   = [];

            foreach ($students as $student) {
                $replacements = $this->buildReplacements($student, $ctx);

                // Nama folder unik per siswa (NIS bisa kosong / kembar)
                $folder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $student->student_number);
                if ($folder === '' || isset($used[$folder])) {
                    $folder = trim($folder . '_' . $student->id, '_');
                }
                $used[$folder] = true;

                foreach (['depan' => $template->content_front, 'belakang' => $template->content_back] as $side => $content) {
                    if (blank($content)) {
                        continue;
                    }
                    $html = $this->generateSingleCardHtml($this->renderStudentCard($replacements, $content), $ctx['font_css']);
                    $images[] = [
                        'path'   => $this->htmlToImage($html, $folder . '-' . $side, $workDir, $format, $ctx['hint_key'] . ':' . $side),
                        'folder' => $folder,
                    ];
                }
            }

            // Satu siswa: file langsung di root zip. Banyak siswa: satu folder per siswa.
            $flat = $students->count() === 1;

            $zip = new ZipArchive();
            if ($zip->open($zipFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Gagal membuat file zip');
            }
            foreach ($images as $img) {
                $zip->addFile($img['path'], $flat ? basename($img['path']) : $img['folder'] . '/' . basename($img['path']));
            }
            $zip->close(); // file gambar baru dibaca saat close(), jadi hapus workDir sesudahnya

            return $this->successResult($zipFilename, $zipFullPath, 'application/zip');
        } catch (\Throwable $th) {
            @unlink($zipFullPath);
            throw $th;
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * Data untuk render gambar kartu di BROWSER (tanpa Node/Chrome di server).
     * Server hanya menyiapkan potongan HTML per sisi + CSS (font & foto sudah data URI);
     * penggambaran ke PNG/JPG dilakukan public/js/student-card-capture.js.
     * CSS dasar sama persis dengan yang dipakai Browsershot (view card-base-css).
     */
    public function browserCards($request): array
    {
        $studentIds = array_values(array_unique((array) $request->student_ids));

        if (count($studentIds) > self::MAX_STUDENTS) {
            throw new DomainException('Maksimal ' . self::MAX_STUDENTS . ' siswa per cetak.');
        }

        $template = $this->modelTemplate->find($request->template_id);
        if (!$template) {
            throw new DomainException('Template tidak ditemukan.');
        }

        $students = $this->getStudents($studentIds);
        if ($students->isEmpty()) {
            throw new DomainException('Data siswa tidak ditemukan.');
        }

        @ini_set('memory_limit', '512M');

        $ctx   = $this->buildContext($template);
        $cards = [];
        $used  = [];

        foreach ($students as $student) {
            $replacements = $this->buildReplacements($student, $ctx);

            // Nama folder unik per siswa (NIS bisa kosong / kembar), sama seperti generateImagesFile()
            $folder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $student->student_number);
            if ($folder === '' || isset($used[$folder])) {
                $folder = trim($folder . '_' . $student->id, '_');
            }
            $used[$folder] = true;

            foreach (['depan' => $template->content_front, 'belakang' => $template->content_back] as $side => $content) {
                if (blank($content)) {
                    continue;
                }
                $cards[] = [
                    'folder' => $folder,
                    'side'   => $side,
                    'html'   => $this->renderStudentCard($replacements, $content),
                ];
            }
        }

        if (!$cards) {
            throw new DomainException('Template belum memiliki desain kartu (depan/belakang).');
        }

        $baseCss = view('pages.std.student-card.card-base-css', [
            'card_width'  => self::CARD_WIDTH_MM,
            'card_height' => self::CARD_HEIGHT_MM,
        ])->render();

        return [
            'template_id' => $template->id,
            'flat'        => $students->count() === 1, // satu siswa: file di root zip
            'css'         => $ctx['font_css'] . "\n" . $baseCss,
            'cards'       => $cards,
        ];
    }

    private function generateSingleCardHtml(string $cardHtml, string $fontCss): string
    {
        return view('pages.std.student-card.single-card', [
            'cardHtml'    => $cardHtml,
            'card_width'  => self::CARD_WIDTH_MM,
            'card_height' => self::CARD_HEIGHT_MM,
            'fontCss'     => $fontCss,
        ])->render();
    }

    /**
     * Render kartu ke PNG/JPG (JPG tanpa transparansi, sudut membulat berlatar putih).
     *
     * Kecepatan: setiap render = 1x start Chrome. Skala awal diambil dari hasil kalibrasi
     * sebelumnya (memori request + cache) sehingga biasanya cukup SATU render. Kalau masih
     * < MIN_IMAGE_BYTES, skala dinaikkan (perkiraan dari ukuran file) dan dirender ulang.
     * Ukuran file naik karena jumlah piksel bertambah, bukan sekadar "dibesarkan".
     * Metadata DPI ditanam agar aplikasi cetak membukanya sebagai 85.6 x 53.98 mm.
     */
    private function htmlToImage(string $html, string $filename, string $directory, string $format = 'png', string $hintKey = ''): string
    {
        $isJpg    = $format === 'jpg';
        $output   = rtrim($directory, '/') . '/' . $filename . '.' . ($isJpg ? 'jpg' : 'png');
        $cacheKey = 'student-card:scale:' . $hintKey . ':' . $format;
        $scale    = $this->startScale($cacheKey);

        // Kartu dirender SEKALI sebagai PDF vektor (teks = outline font, bukan bitmap),
        // lalu dirasterisasi di DPI cetak. Kalau rasterizer tidak ada, jatuh ke screenshot.
        $pdf = $this->renderCardPdf($html, $directory . '/' . $filename . '.pdf');

        for ($pass = 1; $pass <= self::MAX_PASSES; $pass++) {
            if ($pdf === null || !$this->rasterizePdf($pdf, $output, $isJpg, $scale)) {
                $pdf = null; // pass berikutnya langsung screenshot
                $this->screenshotCard($html, $output, $isJpg, $scale);
            }
            $size = filesize($output);

            if ($size >= self::MIN_IMAGE_BYTES || $scale >= self::MAX_SCALE) {
                break;
            }

            // Ukuran file ~ jumlah piksel ~ skala^2; faktor 1.15 sebagai pengaman, dibulatkan ke 0.25
            $next = min(self::MAX_SCALE, ceil($scale * sqrt(self::MIN_IMAGE_BYTES / max($size, 1)) * 1.15 * 4) / 4);
            if ($next <= $scale) {
                break;
            }
            $scale = $next;
        }

        if ($pdf !== null) {
            @unlink($pdf);
        }

        $this->rememberScale($cacheKey, $scale);
        $this->embedDpi($output, $isJpg, (int) round($scale * 96));

        if (filesize($output) < self::MIN_IMAGE_BYTES) {
            if (self::PAD_TO_MIN) {
                $this->padToMinSize($output, $isJpg);
            } else {
                Log::warning("Kartu {$filename} hanya " . round(filesize($output) / 1048576, 2) . ' MB pada skala ' . $scale . ' (desain sederhana, mudah dikompres)');
            }
        }

        return $output;
    }

    private function startScale(string $cacheKey): float
    {
        $hint = $this->scaleHint[$cacheKey] ?? null;

        if ($hint === null) {
            try {
                $hint = (float) Cache::get($cacheKey, self::BASE_SCALE);
            } catch (\Throwable $th) {
                $hint = self::BASE_SCALE;
            }
        }

        return max(self::BASE_SCALE, min(self::MAX_SCALE, $hint));
    }

    /** Hanya naik, tidak turun: foto siswa lain bisa lebih "ringan" dari sampel pertama */
    private function rememberScale(string $cacheKey, float $scale): void
    {
        if ($scale <= ($this->scaleHint[$cacheKey] ?? 0)) {
            return;
        }

        $this->scaleHint[$cacheKey] = $scale;
        try {
            Cache::put($cacheKey, $scale, now()->addDays(self::SCALE_HINT_DAYS));
        } catch (\Throwable $th) {
            // cache tidak tersedia: hanya kehilangan optimasi
        }
    }

    /**
     * Tambah metadata kosong sampai file >= MIN_IMAGE_BYTES. Tidak menyentuh piksel.
     * Gagal tidak fatal.
     */
    private function padToMinSize(string $file, bool $isJpg): void
    {
        try {
            $data = file_get_contents($file);
            if ($data === false) {
                return;
            }

            $missing = self::MIN_IMAGE_BYTES - strlen($data) + 1024; // +1 KB margin
            if ($missing <= 1024) {
                return;
            }

            if ($isJpg) {
                if (substr($data, 0, 2) !== "\xFF\xD8") {
                    return;
                }
                // Sisipkan setelah segmen JFIF (APP0) kalau ada
                $pos = 2;
                if (substr($data, 2, 2) === "\xFF\xE0") {
                    $pos = 4 + unpack('n', substr($data, 4, 2))[1];
                }
                $pad  = '';
                $left = $missing;
                while ($left > 0) {
                    $n     = min(65533, $left);       // 1 segmen COM maksimal 65533 byte data
                    $pad  .= "\xFF\xFE" . pack('n', $n + 2) . str_repeat(' ', $n);
                    $left -= $n + 4;
                }
                $data = substr($data, 0, $pos) . $pad . substr($data, $pos);
            } else {
                if (substr($data, 0, 8) !== "\x89PNG\r\n\x1a\n" || substr($data, -8, 4) !== 'IEND') {
                    return;
                }
                $body  = 'tEXt' . "Comment\0" . str_repeat(' ', max(1, $missing - 20));
                $chunk = pack('N', strlen($body) - 4) . $body . pack('N', crc32($body));
                // Sisipkan tepat sebelum IEND (12 byte terakhir)
                $data  = substr($data, 0, -12) . $chunk . substr($data, -12);
            }

            file_put_contents($file, $data);
            Log::info('Kartu ' . basename($file) . ' dipadding metadata sampai >= 2 MB (desain sederhana pada skala maksimum).');
        } catch (\Throwable $th) {
            Log::warning('Gagal padding ukuran file: ' . $th->getMessage());
        }
    }

    private function screenshotCard(string $html, string $output, bool $isJpg, float $scale): void
    {
        $lastErr = null;

        // Retry 1x: Chrome headless kadang gagal start saat beban tinggi
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                @unlink($output);

                // JPG: ambil PNG lossless dulu, lalu encode sendiri (4:4:4, q100)
                $shot = $isJpg ? $output . '.tmp.png' : $output;
                @unlink($shot);

                $this->newBrowsershot($html)
                    // Tanpa hinting: bentuk & lebar huruf sama dengan desain
                    ->addChromiumArguments(['font-render-hinting=none', 'force-color-profile=srgb'])
                    ->windowSize(324, 204)
                    ->deviceScaleFactor($scale)
                    ->setScreenshotType('png')
                    ->save($shot);

                if (!is_file($shot) || filesize($shot) === 0) {
                    throw new \RuntimeException('File gambar kosong');
                }
                if ($isJpg) {
                    $this->pngToJpeg444($shot, $output);
                }

                if (is_file($output) && filesize($output) > 0) {
                    return;
                }
                throw new \RuntimeException('File gambar kosong');
            } catch (\Throwable $th) {
                $lastErr = $th;
                Log::warning("screenshotCard attempt {$attempt} gagal (" . basename($output) . '): ' . $th->getMessage());
                usleep(500000);
            }
        }

        throw new \RuntimeException('Gagal convert image: ' . $lastErr->getMessage(), 0, $lastErr);
    }

    private bool $warnedNoRaster = false;

    /** Render kartu ke PDF satu halaman seukuran kartu (vektor). null = gagal. */
    private function renderCardPdf(string $html, string $pdfPath): ?string
    {
        try {
            @unlink($pdfPath);

            $this->newBrowsershot($html)
                ->addChromiumArguments(['font-render-hinting=none', 'force-color-profile=srgb'])
                ->emulateMedia('screen')
                ->paperSize(self::CARD_WIDTH_MM, self::CARD_HEIGHT_MM, 'mm')
                ->margins(0, 0, 0, 0)
                ->setOption('displayHeaderFooter', false)
                ->savePdf($pdfPath);

            return is_file($pdfPath) && filesize($pdfPath) > 0 ? $pdfPath : null;
        } catch (\Throwable $th) {
            Log::warning('renderCardPdf gagal, pakai screenshot: ' . $th->getMessage());

            return null;
        }
    }

    /**
     * Rasterisasi halaman 1 PDF ke PNG/JPG pada DPI = skala x 96.
     * Prioritas: pdftoppm (poppler-utils), lalu Imagick+Ghostscript. false = tidak ada yang berhasil.
     */
    private function rasterizePdf(string $pdf, string $output, bool $isJpg, float $scale): bool
    {
        $dpi = (int) round($scale * 96);
        $png = $isJpg ? $output . '.tmp.png' : $output;

        try {
            @unlink($output);
            @unlink($png);

            $done = $this->rasterWithPoppler($pdf, $png, $dpi) || $this->rasterWithImagick($pdf, $png, $dpi);

            if (!$done || !is_file($png) || filesize($png) === 0) {
                if (!$this->warnedNoRaster) {
                    $this->warnedNoRaster = true;
                    Log::warning('Rasterisasi PDF tidak tersedia (pasang poppler-utils / Ghostscript): memakai screenshot Chrome.');
                }

                return false;
            }

            if ($isJpg) {
                $this->pngToJpeg444($png, $output);
            }

            return is_file($output) && filesize($output) > 0;
        } catch (\Throwable $th) {
            Log::warning('rasterizePdf gagal: ' . $th->getMessage());
            @unlink($png);
            @unlink($output);

            return false;
        }
    }

    private function rasterWithPoppler(string $pdf, string $png, int $dpi): bool
    {
        try {
            $process = new \Symfony\Component\Process\Process([
                config('services.card.pdftoppm') ?: 'pdftoppm',
                '-r', (string) $dpi,
                '-png', '-singlefile',
                '-f', '1', '-l', '1',
                $pdf,
                substr($png, 0, -4), // pdftoppm menambahkan .png sendiri
            ]);
            $process->setTimeout(120);
            $process->run();

            return $process->isSuccessful() && is_file($png);
        } catch (\Throwable $th) {
            return false;
        }
    }

    private function rasterWithImagick(string $pdf, string $png, int $dpi): bool
    {
        if (!extension_loaded('imagick')) {
            return false;
        }

        try {
            $im = new \Imagick();
            $im->setResolution($dpi, $dpi); // harus sebelum readImage
            $im->readImage($pdf . '[0]');
            $im->setImageBackgroundColor('white');
            $im->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
            $im->setImageFormat('png');
            $im->writeImage($png);
            $im->clear();

            return is_file($png);
        } catch (\Throwable $th) {
            return false; // sering karena policy ImageMagick memblokir PDF
        }
    }

    /** PNG -> JPG kualitas 100 tanpa chroma subsampling (tepi huruf berwarna tetap tajam) */
    private function pngToJpeg444(string $png, string $jpg): void
    {
        if (extension_loaded('imagick')) {
            $im = new \Imagick($png);
            $im->setImageBackgroundColor('white');
            $im->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE); // sudut transparan -> putih
            $im->setImageFormat('jpeg');
            $im->setImageCompressionQuality(100);
            $im->setSamplingFactors(['1x1', '1x1', '1x1']);
            $im->stripImage();
            $im->writeImage($jpg);
            $im->clear();
        } else {
            $src = imagecreatefrompng($png);
            if (!$src) {
                throw new \RuntimeException('PNG tidak bisa dibaca');
            }
            $dst = imagecreatetruecolor(imagesx($src), imagesy($src));
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopy($dst, $src, 0, 0, 0, 0, imagesx($src), imagesy($src));
            imagejpeg($dst, $jpg, 100);
            imagedestroy($src);
            imagedestroy($dst);
        }

        @unlink($png);
    }

    /**
     * Tanam metadata DPI: PNG lewat chunk pHYs, JPG lewat header JFIF.
     * Gagal menanam tidak fatal: gambar tetap valid, hanya tanpa info DPI.
     */
    private function embedDpi(string $file, bool $isJpg, int $dpi): void
    {
        try {
            $data = file_get_contents($file);
            if ($data === false) {
                return;
            }

            if ($isJpg) {
                // JFIF APP0: byte 13 = satuan (1 = dpi), byte 14-17 = densitas X/Y
                if (substr($data, 0, 4) !== "\xFF\xD8\xFF\xE0" || substr($data, 6, 5) !== "JFIF\0") {
                    return;
                }
                $data = substr_replace($data, "\x01" . pack('nn', $dpi, $dpi), 13, 5);
            } else {
                if (substr($data, 0, 8) !== "\x89PNG\r\n\x1a\n" || substr($data, 12, 4) !== 'IHDR'
                    || strpos(substr($data, 0, 200), 'pHYs') !== false) {
                    return;
                }
                $ppm   = (int) round($dpi / 0.0254); // piksel per meter
                $body  = 'pHYs' . pack('NNC', $ppm, $ppm, 1);
                $chunk = pack('N', 9) . $body . pack('N', crc32($body));
                // Sisipkan tepat setelah chunk IHDR (8 signature + 25 IHDR)
                $data  = substr($data, 0, 33) . $chunk . substr($data, 33);
            }

            file_put_contents($file, $data);
        } catch (\Throwable $th) {
            Log::warning('Gagal menanam DPI: ' . $th->getMessage());
        }
    }

    /* ------------------------------------------------------------------
     |  PDF
     | ------------------------------------------------------------------ */

    public function generatePdfFile($students, $template, string $paperType = 'A4'): array
    {
        $paperType = isset(self::PAPER_SIZES[$paperType]) ? $paperType : 'A4';
        $ctx       = $this->buildContext($template);

        // Daftar kartu datar: depan, belakang, depan, belakang, ...
        $cards = [];
        foreach ($students as $student) {
            $replacements = $this->buildReplacements($student, $ctx);
            foreach ([$template->content_front, $template->content_back] as $content) {
                if (filled($content)) {
                    $cards[] = $this->renderStudentCard($replacements, $content);
                }
            }
        }

        $html = $this->generatePreviewHtml($cards, $paperType, $ctx['font_css']);

        return $this->generatePdfWithBrowsershot($html, $paperType);
    }

    private function generatePreviewHtml(array $cards, string $paperType, string $fontCss): string
    {
        $paper = self::PAPER_SIZES[$paperType] + ['name' => $paperType];

        return view('pages.std.student-card.print', [
            'cards'       => $cards,
            'paper_size'  => $paper,
            'layout'      => $this->calculateLayout($paper),
            'card_width'  => self::CARD_WIDTH_MM,
            'card_height' => self::CARD_HEIGHT_MM,
            'fontCss'     => $fontCss,
        ])->render();
    }

    /**
     * Hitung otomatis jumlah kolom/baris per halaman berdasarkan ukuran kertas.
     * Membandingkan kartu landscape vs diputar 90°, lalu pilih yang muat paling banyak.
     * Jumlah per halaman selalu genap supaya pasangan depan-belakang tidak terpisah halaman.
     */
    private function calculateLayout(array $paper): array
    {
        $margin  = $paper['margin'] ?? self::PAGE_MARGIN_MM;
        $gap     = $paper['gap'] ?? self::CARD_GAP_MM;
        $usableW = $paper['width'] - 2 * $margin;
        $usableH = $paper['height'] - 2 * $margin;

        $fit = function (float $cellW, float $cellH) use ($usableW, $usableH, $gap) {
            $cols = (int) floor(($usableW + $gap + 0.01) / ($cellW + $gap));
            $rows = (int) floor(($usableH + $gap + 0.01) / ($cellH + $gap));
            $count = $cols * $rows;
            if ($count > 1 && $count % 2 === 1) {
                $count--;
            }
            return ['cols' => $cols, 'rows' => $rows, 'count' => $count];
        };

        $normal  = $fit(self::CARD_WIDTH_MM, self::CARD_HEIGHT_MM);
        $rotated = $fit(self::CARD_HEIGHT_MM, self::CARD_WIDTH_MM);

        $useRotated = $rotated['count'] > $normal['count'];
        $best       = $useRotated ? $rotated : $normal;

        if ($best['count'] < 1) {
            throw new DomainException('Ukuran kertas terlalu kecil untuk kartu ini.');
        }

        return [
            'rotated'  => $useRotated,
            'cols'     => $best['cols'],
            'rows'     => $best['rows'],
            'per_page' => $best['count'],
            'cell_w'   => $useRotated ? self::CARD_HEIGHT_MM : self::CARD_WIDTH_MM,
            'cell_h'   => $useRotated ? self::CARD_WIDTH_MM : self::CARD_HEIGHT_MM,
            'margin'   => $margin,
            'gap'      => $gap,
            'trim'     => $paper['trim'] ?? 0.5, // pengurang tinggi .page agar tidak muncul halaman kosong
        ];
    }

    private function generatePdfWithBrowsershot(string $html, string $paperType): array
    {
        $paper = self::PAPER_SIZES[$paperType];

        $pdf = $this->newBrowsershot($html)
            ->paperSize($paper['width'], $paper['height'], 'mm')
            ->margins(0, 0, 0, 0)
            ->setOption('displayHeaderFooter', false)
            ->pdf();

        $filename = 'kartu-siswa-' . date('Ymd-His') . '.pdf';
        $fullPath = $this->exportDir() . '/' . Str::uuid() . '.pdf';

        file_put_contents($fullPath, $pdf);

        return $this->successResult($filename, $fullPath, 'application/pdf');
    }

    /* ------------------------------------------------------------------
     |  Template & placeholder
     | ------------------------------------------------------------------ */

    /**
     * Data yang sama untuk semua siswa dihitung SEKALI per request.
     */
    private function buildContext($template): array
    {
        $combined = ($template->content_front ?? '') . ($template->content_back ?? '');

        return [
            'font_css'      => $this->fontFaceCss($combined),
            'hint_key'      => md5($combined),
            'issued_date'   => now()->format('d/m/Y'),
            // QR/barcode hanya digenerate kalau template memakainya
            'needs_qr'      => stripos($combined, 'qr_code.png') !== false,
            'needs_barcode' => stripos($combined, 'barcode.png') !== false,
        ];
    }

    /**
     * Peta placeholder => nilai untuk satu siswa.
     * Teks di-escape supaya data siswa (mis. nama mengandung < >) tidak merusak/menyuntik HTML.
     */
    private function buildReplacements($student, array $ctx): array
    {
        $text = fn ($v) => filled($v) ? e((string) $v) : '-';

        $dobRaw = $student->date_of_birth ?? $student->birth_date;
        $dob = $dobRaw ? Carbon::parse($dobRaw)->format('d/m/Y') : '-';
        $pob = filled($student->place_of_birth ?? $student->birth_place) ? ($student->place_of_birth ?? $student->birth_place) : '-';

        $nik   = (string) ($student->nik ?? '');
        $nisn   = (string) ($student->nisn ?? '');
        $nipd   = (string) ($student->nipd ?? '');
        $gender   = (string) ($student->gender ?? '');
        $religion   = (string) ($student->religion ?? '');
        $photo = $this->studentPhotoUri($student);
        $address = (string) $student->addressLatest?->address ?? '-';


        $class = $student?->classRoomLatest?->class;
        $kelas = $class?->name;

        // Jurusan (vocation) berasal dari sys_majors lewat std_students.major_id.
        // Siswa yang belum punya jurusan: cadangan lama, program diambil dari nama kelas
        // (mis. "XI TKJ 2" -> "TKJ").
        $jurusan        = $student->jurusan;
        $vocational     = $jurusan?->code;
        if (blank($vocational) && $kelas) {
            $vocational = trim(preg_replace(['/^(XII|XI|X)\s+/i', '/\s+\d+$/'], '', $kelas));
        }

        $qr = $barcode = '';
        if ($ctx['needs_qr']) {
            $qr = $this->generateQRCode($nik) ?: $this->imageToDataUri('default/qr_code.png');
        }
        if ($ctx['needs_barcode']) {
            $barcode = $this->generateBarcode($nik) ?: $this->imageToDataUri('default/barcode.png');
        }

        // '[student_name]' => e($student->name ?? '-'),
        // '[nik]' => e($student->nik ?? '-'),
        // '[nisn]' => e($student->nisn ?? '-'),
        // '[nipd]' => e($student->nipd ?? '-'),
        // '[gender]' => e($student->gender ?? '-'),
        // '[religion]' => e($student->religion ?? '-'),
        // '[address]' => e($student->addressLatest?->address ?? '-'),
        // '[place_and_date_of_birth]' => e($placeAndDateOfBirth),
        // '[class_name]' => e($student->classRoomLatest?->class?->name ?? '-'),
        // '[phone_number]' => e($student->mobile ?? '-'),
        // '[issued_date]' => $issuedDate,
        // '[photo]' => $studentPhoto,

        return [
            'vars' => [
                '[student_name]'            => $text($student->name),
                '[nik]'                     => $text($nik),
                '[nisn]'                    => $text($nisn),
                '[nipd]'                    => $text($nipd),
                '[gender]'                  => $text($gender),
                '[vocational]'              => $text($vocational),
                '[religion]'                => $text($religion),
                '[address]'                 => $text($address),
                '[place_and_date_of_birth]' => e($pob . ', ' . $dob),
                '[class_name]'              => $text($student->classRoomLatest?->class?->name),
                '[phone_number]'            => $text($student->mobile),
                '[issued_date]'             => $ctx['issued_date'],
                '[photo]'                   => $photo,
            ],
            // Gambar placeholder di template (dicocokkan lewat nama file) => data URI milik siswa
            'images' => [
                'qr_code.png'     => $qr,
                'barcode.png'     => $barcode,
                'avatar/user.png' => $photo,
            ],
        ];
    }

    /**
     * Ganti teks placeholder (strtr sekali jalan), lalu ganti gambar placeholder.
     */
    private function renderStudentCard(array $data, ?string $template): string
    {
        $html = strtr($template ?? '', $data['vars']);

        return $this->replaceCardImages($html, $data['images']);
    }

    /**
     * Ganti src <img> placeholder (qr_code.png, barcode.png, avatar/user.png) dengan data URI siswa.
     * Dicocokkan lewat nama file, karena editor template menyimpan <img> dengan atribut style
     * sehingga pencocokan string persis tidak akan pernah cocok. Atribut lain dipertahankan.
     */
    private function replaceCardImages(string $html, array $images): string
    {
        return preg_replace_callback('/<img\b[^>]*>/i', function ($match) use ($images) {
            $tag = $match[0];

            foreach ($images as $needle => $dataUri) {
                if (!$dataUri || stripos($tag, $needle) === false) {
                    continue;
                }

                // QR/barcode: tepi kotak/garis harus tegas, bukan diblur saat diperbesar
                // (SVG sudah vektor, tidak perlu pixelated)
                $crisp = in_array($needle, ['qr_code.png', 'barcode.png'], true)
                    && !str_starts_with($dataUri, 'data:image/svg+xml');

                $tag = preg_replace_callback('/(?<![\w-])src\s*=\s*(["\']).*?\1/is', function () use ($dataUri) {
                    return 'src="' . $dataUri . '"';
                }, $tag, 1);

                // template lama tanpa style: isi penuh kotak komponen
                if (stripos($tag, 'style=') === false) {
                    $tag = preg_replace('/<img\b/i', '<img style="display:block;width:100%;height:100%;object-fit:cover' . ($crisp ? ';image-rendering:pixelated' : '') . '"', $tag, 1);
                } elseif ($crisp) {
                    $tag = preg_replace('/style\s*=\s*(["\'])/i', 'style=${1}image-rendering:pixelated;', $tag, 1);
                }

                break;
            }

            return $tag;
        }, $html);
    }

    /* ------------------------------------------------------------------
     |  Gambar, QR, Barcode
     | ------------------------------------------------------------------ */

    private function studentPhotoUri($student): string
    {
        $uri = $student->avatar ? $this->imageToDataUri($student->avatar) : '';

        return $uri !== '' ? $uri : $this->imageToDataUri('avatar/user.png');
    }

    /**
     * File di storage/app/public -> data URI. Foto besar (mis. dari kamera HP)
     * diperkecil dulu supaya HTML & PDF tidak membengkak.
     */
    private function imageToDataUri(string $relativePath, int $maxSide = 3000): string
    {
        if (isset($this->imageCache[$relativePath])) {
            return $this->imageCache[$relativePath];
        }

        $uri = '';
        try {
            // dibaca lewat ImageUploadService supaya tetap jalan bila foto berada di file server
            $data = app(\App\Services\Core\ImageUploadService::class)->read($relativePath);

            if ($data !== null) {
                $mime = [
                    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                    'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
                ][strtolower(pathinfo($relativePath, PATHINFO_EXTENSION))] ?? 'image/png';

                if ($data !== false) {
                    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                        [$data, $mime] = $this->preparePhoto($data, $mime, $maxSide);
                    }
                    $uri = 'data:' . $mime . ';base64,' . base64_encode($data);
                }
            } else {
                Log::warning('Student card image not found: ' . $relativePath);
            }
        } catch (\Throwable $th) {
            Log::error('Error converting image to data URI: ' . $th->getMessage());
        }

        return $this->imageCache[$relativePath] = $uri;
    }

    private function downscaleImage(string $data, string $mime, int $maxSide): array
    {
        if (!function_exists('imagecreatefromstring')) {
            return [$data, $mime];
        }

        $info = @getimagesizefromstring($data);
        if (!$info || max($info[0], $info[1]) <= $maxSide) {
            return [$data, $mime];
        }

        $src = @imagecreatefromstring($data);
        if (!$src) {
            return [$data, $mime];
        }

        // GD membuang EXIF, sedangkan foto kamera HP umumnya disimpan miring + tag orientasi.
        // Tanpa koreksi ini foto yang diperkecil tampil terputar di kartu.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = $this->exifRotation($data);
            if ($angle !== 0 && ($rot = @imagerotate($src, $angle, 0))) {
                imagedestroy($src);
                $src = $rot;
                if (abs($angle) === 90) {
                    [$info[0], $info[1]] = [$info[1], $info[0]];
                }
            }
        }

        $ratio = $maxSide / max($info[0], $info[1]);
        $nw    = max(1, (int) round($info[0] * $ratio));
        $nh    = max(1, (int) round($info[1] * $ratio));
        $dst   = imagecreatetruecolor($nw, $nh);

        if ($mime !== 'image/jpeg') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $info[0], $info[1]);

        ob_start();
        if ($mime === 'image/jpeg') {
            imagejpeg($dst, null, 95);
        } else {
            imagepng($dst); // webp -> png
            $mime = 'image/png';
        }
        $out = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return $out ? [$out, $mime] : [$data, $mime];
    }

    /* ------------------------------------------------------------------
     |  Persiapan foto untuk cetak (Imagick, cadangan GD)
     | ------------------------------------------------------------------ */

    /** Lokasi profil sRGB (dicari sekali per request) */
    private ?string $srgbIccPath = null;
    private bool $srgbIccLooked  = false;
    private bool $warnedNoImagick = false;

    /**
     * Siapkan foto untuk cetak. Dengan Imagick: koreksi orientasi EXIF, profil warna -> sRGB,
     * resize Lanczos (hanya kalau lebih besar dari $maxSide), sharpen ringan. Foto yang sudah
     * beres (ukuran wajar, orientasi normal, sRGB) dikembalikan APA ADANYA supaya tidak
     * di-encode ulang. Tanpa Imagick: pakai GD seperti sebelumnya.
     */
    private function preparePhoto(string $data, string $mime, int $maxSide): array
    {
        $result = $this->prepareWithImagick($data, $mime, $maxSide);

        if ($result === null && !extension_loaded('imagick') && !$this->warnedNoImagick) {
            $this->warnedNoImagick = true;
            Log::warning('Ekstensi Imagick tidak terpasang: foto diproses dengan GD (kualitas resize lebih rendah).');
        }

        return $result ?? $this->downscaleImage($data, $mime, $maxSide);
    }

    /** @return array{0:string,1:string}|null null = Imagick tidak tersedia / gagal (pakai GD) */
    private function prepareWithImagick(string $data, string $mime, int $maxSide): ?array
    {
        if (!extension_loaded('imagick') || !class_exists(\Imagick::class)) {
            return null;
        }

        $im = null;
        try {
            $im = new \Imagick();
            $im->readImageBlob($data);

            $orientation = $im->getImageOrientation();
            $needsOrient = in_array($orientation, [
                \Imagick::ORIENTATION_TOPRIGHT, \Imagick::ORIENTATION_BOTTOMRIGHT, \Imagick::ORIENTATION_BOTTOMLEFT,
                \Imagick::ORIENTATION_LEFTTOP, \Imagick::ORIENTATION_RIGHTTOP, \Imagick::ORIENTATION_RIGHTBOTTOM,
                \Imagick::ORIENTATION_LEFTBOTTOM,
            ], true);

            $icc = '';
            try {
                $icc = (string) $im->getImageProfile('icc');
            } catch (\Throwable $e) {
                // tidak ada profil ICC
            }
            $needsIcc  = $icc !== '' && stripos($icc, 'sRGB') === false;
            $isCmyk    = $im->getImageColorspace() === \Imagick::COLORSPACE_CMYK;
            $oversize  = max($im->getImageWidth(), $im->getImageHeight()) > $maxSide;

            if (!$needsOrient && !$needsIcc && !$isCmyk && !$oversize) {
                $im->clear();

                return [$data, $mime]; // sudah siap cetak, jangan di-encode ulang
            }

            if ($needsOrient) {
                $this->imagickOrient($im, $orientation);
            }

            if ($needsIcc || $isCmyk) {
                $this->imagickToSrgb($im, $needsIcc);
            }

            if ($oversize) {
                $w     = $im->getImageWidth();
                $h     = $im->getImageHeight();
                $ratio = $maxSide / max($w, $h);
                $im->resizeImage(max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)), \Imagick::FILTER_LANCZOS, 1);
                $im->unsharpMaskImage(0, 0.6, 0.8, 0.02); // sharpen ringan, mengembalikan ketajaman setelah resize
            }

            if ($mime === 'image/jpeg') {
                $im->setImageFormat('jpeg');
                $im->setImageCompressionQuality(95);
                $im->setSamplingFactors(['1x1', '1x1', '1x1']); // tanpa chroma subsampling: tepi warna lebih tajam
            } else {
                $im->setImageFormat('png'); // webp -> png (alpha dipertahankan)
                $im->setImageCompressionQuality(95);
                $mime = 'image/png';
            }

            $im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
            try {
                $im->removeImageProfile('exif'); // cegah orientasi dikoreksi dua kali oleh Chrome
            } catch (\Throwable $e) {
                // tidak ada EXIF
            }

            $out = $im->getImageBlob();
            $im->clear();

            return $out !== '' ? [$out, $mime] : null;
        } catch (\Throwable $th) {
            Log::warning('Imagick gagal memproses foto, beralih ke GD: ' . $th->getMessage());
            if ($im instanceof \Imagick) {
                $im->clear();
            }

            return null;
        }
    }

    /** Terapkan tag orientasi EXIF ke piksel (rotasi/mirror) */
    private function imagickOrient(\Imagick $im, int $o): void
    {
        $bg = new \ImagickPixel('none');

        switch ($o) {
            case \Imagick::ORIENTATION_TOPRIGHT:    $im->flopImage(); break;
            case \Imagick::ORIENTATION_BOTTOMRIGHT: $im->rotateImage($bg, 180); break;
            case \Imagick::ORIENTATION_BOTTOMLEFT:  $im->flipImage(); break;
            case \Imagick::ORIENTATION_LEFTTOP:     $im->flopImage(); $im->rotateImage($bg, 270); break;
            case \Imagick::ORIENTATION_RIGHTTOP:    $im->rotateImage($bg, 90); break;
            case \Imagick::ORIENTATION_RIGHTBOTTOM: $im->flopImage(); $im->rotateImage($bg, 90); break;
            case \Imagick::ORIENTATION_LEFTBOTTOM:  $im->rotateImage($bg, 270); break;
        }
    }

    /**
     * Ubah ke sRGB. Foto berprofil lebar (Display P3, Adobe RGB) yang dibiarkan akan berubah
     * warna kulit/wajah. Kalau file profil sRGB tidak ditemukan, profil bawaan foto dibiarkan
     * (Chrome tetap membacanya); CMYK tetap dikonversi.
     */
    private function imagickToSrgb(\Imagick $im, bool $hasIcc): void
    {
        $srgb = $this->srgbProfilePath();

        if ($hasIcc && $srgb !== null) {
            $im->profileImage('icc', (string) file_get_contents($srgb));

            return;
        }

        if ($im->getImageColorspace() === \Imagick::COLORSPACE_CMYK) {
            $im->transformImageColorspace(\Imagick::COLORSPACE_SRGB);
        }
    }

    /** Cari file profil sRGB. Bisa diatur lewat config('services.card.srgb_icc') */
    private function srgbProfilePath(): ?string
    {
        if ($this->srgbIccLooked) {
            return $this->srgbIccPath;
        }
        $this->srgbIccLooked = true;

        $candidates = array_filter([
            config('services.card.srgb_icc'),
            storage_path('app/icc/sRGB.icc'),
            '/usr/share/color/icc/colord/sRGB.icc',
            '/usr/share/color/icc/ghostscript/srgb.icc',
            '/usr/share/ghostscript/iccprofiles/srgb.icc',
            '/usr/share/color/icc/sRGB.icc',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $this->srgbIccPath = $path;
            }
        }

        return null;
    }

    /** Sudut putar (searah GD imagerotate) dari tag EXIF Orientation; 0 kalau tidak perlu */
    private function exifRotation(string $jpeg): int
    {
        try {
            $h = fopen('php://memory', 'r+');
            fwrite($h, $jpeg);
            rewind($h);
            $exif = @exif_read_data($h);
            fclose($h);

            return [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
        } catch (\Throwable $th) {
            return 0;
        }
    }

    /** QR Code base64 (butuh endroid/qr-code) */
    private function generateQRCode(string $data): string
    {
        try {
            if (class_exists(\Endroid\QrCode\QrCode::class)) {
                // SVG = vektor, tajam di skala berapa pun (PNG 300 px jadi kotak-kotak saat diperbesar)
                $result = (new \Endroid\QrCode\Writer\SvgWriter())->write(new \Endroid\QrCode\QrCode($data));

                return 'data:image/svg+xml;base64,' . base64_encode($result->getString());
            }
        } catch (\Throwable $th) {
            Log::warning('QR code gagal dibuat: ' . $th->getMessage());
        }

        return '';
    }

    /** Barcode base64 (butuh picqer/php-barcode-generator) */
    private function generateBarcode(string $data): string
    {
        try {
            if (class_exists(\Picqer\Barcode\BarcodeGeneratorSVG::class)) {
                $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
                // faktor 4 x tinggi 60 = rasio sama dengan versi PNG lama
                $svg = $generator->getBarcode($data, $generator::TYPE_CODE_128, 4, 60);
                // crispEdges: cegah celah tipis antar batang saat diskalakan
                $svg = preg_replace('/<svg\b/', '<svg shape-rendering="crispEdges"', $svg, 1);

                return 'data:image/svg+xml;base64,' . base64_encode($svg);
            }
        } catch (\Throwable $th) {
            Log::warning('Barcode gagal dibuat: ' . $th->getMessage());
        }

        return '';
    }

    /* ------------------------------------------------------------------
     |  Infrastruktur
     | ------------------------------------------------------------------ */

    /**
     * Konfigurasi Browsershot terpusat (path Chrome/Node, sandbox, argumen hemat resource)
     */
    private function newBrowsershot(string $html): Browsershot
    {
        $bs = Browsershot::html($html)
            ->timeout(120)
            ->noSandbox() // wajib di Docker / user www-data
            ->addChromiumArguments(['disable-gpu', 'disable-dev-shm-usage'])
            ->setOption('waitUntil', 'networkidle2')
            ->setOption('printBackground', true);

        // CHROME_PATH = variabel .env yang sudah dipakai CardTemplateService (preview)
        if ($chrome = config('services.browsershot.chrome_path') ?: env('CHROME_PATH')) {
            $bs->setChromePath($chrome);
        }
        if ($node = config('services.browsershot.node_binary')) {
            $bs->setNodeBinary($node);
        }
        if ($npm = config('services.browsershot.npm_binary')) {
            $bs->setNpmBinary($npm);
        }
        if ($modules = config('services.browsershot.node_modules_path')) {
            $bs->setIncludePath($modules); // contoh: /var/www/node_modules/.bin
        }

        return $bs;
    }

    /**
     * @param string $filename Nama file untuk unduhan user
     * @param string $fullPath Lokasi file sementara di server (dihapus controller setelah dikirim)
     */
    private function successResult(string $filename, string $fullPath, string $mime): array
    {
        return [
            'status' => 'success',
            'code'   => 200,
            'data'   => [
                'file'      => $filename,
                'full_path' => $fullPath,
                'mime'      => $mime,
            ],
        ];
    }

    /** Folder sementara NON-publik (tidak bisa diakses lewat URL) untuk file yang akan diunduh */
    private function exportDir(): string
    {
        $dir = storage_path('app/temp-student-cards/exports');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /**
     * Jaring pengaman: hapus sisa file sementara yang tertinggal (unduhan dibatalkan,
     * proses mati di tengah jalan) dan file hasil cetak versi lama di disk public.
     */
    private function cleanupOldExports(): void
    {
        $threshold = now()->subMinutes(self::ORPHAN_TTL_MINUTES)->getTimestamp();

        // Versi lama menyimpan hasil cetak di disk public (bisa diakses lewat URL): bersihkan
        $disk = Storage::disk('public');
        foreach (['pdf-student-cards', 'image-student-cards'] as $dir) {
            foreach ($disk->files($dir) as $file) {
                try {
                    if ($disk->lastModified($file) < $threshold) {
                        $disk->delete($file);
                    }
                } catch (\Throwable $th) {
                    // dibersihkan pada request berikutnya
                }
            }
        }

        $tmp = storage_path('app/temp-student-cards');
        if (!is_dir($tmp)) {
            return;
        }
        foreach (File::directories($tmp) as $dir) {
            if (basename($dir) === 'exports') {
                foreach (File::files($dir) as $file) {
                    if ($file->getMTime() < $threshold) {
                        @unlink($file->getPathname());
                    }
                }
            } elseif (filemtime($dir) < $threshold) {
                File::deleteDirectory($dir);
            }
        }
    }
}