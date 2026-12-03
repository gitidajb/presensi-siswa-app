<?php

namespace App\Http\Controllers;

use App\DataTables\Core\AttendanceDataTable;
use App\DataTables\HomeRoomProblemsDataTable;
use App\DataTables\LogsDataTable;
use App\Jobs\SendMail;
use App\Models\LembagaSekolah;
use App\Models\Sys\SchoolInstitution;
use App\Services\MigrasiTarifServices;
use App\Services\PasangBaruServices;
use App\Services\PelangganServices;
use App\Services\PerubahanDayaServices;
use App\Services\PdfAnnotationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    protected   $servicePelanggan;

    public function __construct()
    {
        // $this->servicePelanggan         = new PelangganServices;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(AttendanceDataTable $dataTable, Request $request)
    {
        $data['today']          = Carbon::now()->translatedFormat('l, d F Y H:i');

        // Data ringkasan dashboard; bila gagal, halaman tetap tampil (tanpa kartu ringkasan)
        try {
            $data['dash'] = app(\App\Services\Core\AdminDashboardServices::class)->build();
            // dd($data['dash']);
        } catch (\Throwable $e) {
            Log::warning('Dashboard admin gagal dimuat: ' . $e->getMessage());
            $data['dash'] = null;
        }

        return $dataTable->render('pages.home', $data);
    }

    function switchLembaga(Request $request) {
        $lembaga = SchoolInstitution::where('id', $request->lembaga)->first();
        session(['lembaga' => $lembaga]);
        return true;
    }


    function testMail()
    {
        $data[] = [
            'view' => 'mail.test-mail',
            'subject' => 'Test Mail',
            'title' => 'Test Mail',
            'email' => 'ahmadjanuarbudiono@gmail.com',
            'data'  => [
                'name'                      => "Ahmad Januar Budiono",
                'email'                     => "ahmadjanuarbudiono@gmail.com",
            ],
        ];
        dispatch(new SendMail($data));
    }

    function openPdf()
    {
        $filePath = 'temp/kartu-siswa-1762915546.pdf';
        $fileUrl = Storage::url($filePath);  // Use Storage::url() to get the HTTP URL
        
        return view('pdf', [
            'filePath' => $filePath,
            'fileUrl' => $fileUrl
        ]);
    }

    /**
     * View PDF dengan notes dalam format HTML (printable)
     */
    function viewPdfWithNotes($filename)
    {
        $pdfPath = 'pdf-output/' . $filename . '.pdf';
        $notesPath = 'pdf-output/' . $filename . '-notes.json';
        
        $fullPdfPath = Storage::disk('public')->path($pdfPath);
        $fullNotesPath = Storage::disk('public')->path($notesPath);
        
        if (!file_exists($fullPdfPath)) {
            abort(404, 'PDF not found');
        }
        
        $notes = [];
        if (file_exists($fullNotesPath)) {
            $notesData = json_decode(file_get_contents($fullNotesPath), true);
            $notes = $notesData['notes'] ?? [];
        }
        
        return view('pdf-with-notes', [
            'pdfUrl' => Storage::url($pdfPath),
            'notes' => $notes,
            'filename' => basename($filename)
        ]);
    }

    /**
     * Generate PDF dengan catatan
     * 
     * Expected payload:
     * {
     *   "filePath": "temp/kartu-siswa-1762915546.pdf",
     *   "notes": [
     *     {
     *       "id": 1762955365698,
     *       "text": "catatan",
     *       "page": 1,
     *       "x": 509,
     *       "y": 1082,
     *       "timestamp": "12/11/2025, 20.49.25"
     *     }
     *   ]
     * }
     */
    function generatePdfWithNotes(Request $request)
    {
        try {
            // Validasi input
            $validated = $request->validate([
                'filePath' => 'required|string',
                'notes' => 'required|array|min:1',
                'notes.*.id' => 'required|numeric',
                'notes.*.text' => 'required|string|max:500',
                'notes.*.page' => 'required|integer|min:1',
                'notes.*.x' => 'required|numeric',
                'notes.*.y' => 'required|numeric',
                'notes.*.timestamp' => 'required|string',
            ]);

            Log::info('PDF Generation Request', $validated);

            // Resolve file path - file ada di public disk
            $filePath = $validated['filePath'];
            $fullPath = Storage::disk('public')->path($filePath);
            
            Log::info('Full path resolved: ' . $fullPath);
            Log::info('File exists: ' . (file_exists($fullPath) ? 'YES' : 'NO'));

            if (!file_exists($fullPath)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'File PDF tidak ditemukan: ' . $filePath,
                ], 404);
            }

            // Initialize mPDF
            $pdf = new \Mpdf\Mpdf([
                'mode' => 'c',
                'format' => 'A4',
                'orientation' => 'P',
            ]);

            Log::info('mPDF initialized');

            // Load source PDF
            $pageCount = $pdf->SetSourceFile($fullPath);
            Log::info('PDF loaded with ' . $pageCount . ' pages');

            // Group notes by page
            $notesByPage = [];
            foreach ($validated['notes'] as $note) {
                $page = intval($note['page']);
                if (!isset($notesByPage[$page])) {
                    $notesByPage[$page] = [];
                }
                $notesByPage[$page][] = $note;
            }

            Log::info('Notes grouped by page: ' . json_encode(array_keys($notesByPage)));

            // Process each page
            for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                // Import page
                $templateId = $pdf->ImportPage($pageNum);
                Log::info('Imported page ' . $pageNum);

                // Use template
                $pdf->UseTemplate($templateId);
                Log::info('Using template for page ' . $pageNum);

                // Add notes for this page
                if (isset($notesByPage[$pageNum])) {
                    foreach ($notesByPage[$pageNum] as $index => $note) {
                        $this->drawNoteOnPdf($pdf, $note, $index + 1);
                    }
                    Log::info('Added ' . count($notesByPage[$pageNum]) . ' notes to page ' . $pageNum);
                }

                // Add new page if not last
                if ($pageNum < $pageCount) {
                    $pdf->AddPage();
                }
            }

            // Create output filename
            $outputFileName = 'kartu-siswa-annotated-' . Auth::id() . '-' . time();
            $outputPath = 'pdf-output/' . $outputFileName . '.pdf';
            $fullOutputPath = Storage::disk('public')->path($outputPath);

            // Create directory if needed
            $outputDir = dirname($fullOutputPath);
            if (!is_dir($outputDir)) {
                mkdir($outputDir, 0755, true);
                Log::info('Created directory: ' . $outputDir);
            }

            // Save PDF
            $pdf->Output($fullOutputPath, 'F');
            Log::info('PDF saved to: ' . $fullOutputPath);

            // Save metadata
            $metadataPath = str_replace('.pdf', '-notes.json', $fullOutputPath);
            $metadata = [
                'source_file' => basename($fullPath),
                'generated_at' => now()->toIso8601String(),
                'notes_count' => count($validated['notes']),
                'notes' => $validated['notes'],
            ];
            file_put_contents($metadataPath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            Log::info('Metadata saved to: ' . $metadataPath);

            return response()->json([
                'status' => 'success',
                'message' => 'PDF berhasil dibuat dengan catatan',
                'download_url' => Storage::url($outputPath),
                'filename' => $outputFileName,
            ], 201);

        } catch (\Exception $e) {
            Log::error('PDF Generation Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Draw single note on PDF page
     * Convert pixel coordinates to mm and draw circle + text
     */
    private function drawNoteOnPdf(&$pdf, $note, $noteNumber)
    {
        // Get coordinates
        $x = intval($note['x'] ?? 50);
        $y = intval($note['y'] ?? 50);
        $text = $note['text'] ?? '';

        // Convert pixel coordinates to mm
        // 96 DPI = standard screen DPI
        // 25.4 mm = 1 inch
        $x_mm = ($x / 96) * 25.4;
        $y_mm = ($y / 96) * 25.4;

        Log::info("Drawing note $noteNumber at pixel($x, $y) -> mm($x_mm, $y_mm)");

        // Set colors: Yellow circle with orange border
        $pdf->SetFillColor(255, 255, 0);      // Yellow fill
        $pdf->SetDrawColor(255, 165, 0);      // Orange border
        $pdf->SetTextColor(255, 100, 0);      // Orange text

        // Draw circle
        $circleSize = 4; // mm
        $pdf->Circle($x_mm + 2, $y_mm + 2, 2, 'DF');

        // Add number in circle
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetXY($x_mm, $y_mm);
        $pdf->Cell($circleSize, $circleSize, $noteNumber, 0, 0, 'C', true);

        // Add note text nearby
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(0, 0, 0);  // Black text
        $pdf->SetXY($x_mm + 6, $y_mm);
        $pdf->MultiCell(40, 3, substr($text, 0, 100), 0, 'L');

        Log::info("Note $noteNumber drawn successfully");
    }
}