<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PdfAnnotationService
{
    /**
     * Generate PDF baru dengan catatan/anotasi
     * Menggunakan mPDF untuk menambah catatan ke PDF
     * 
     * @param string $sourcePdfPath Full path ke file PDF original
     * @param array $notes Array catatan dengan struktur: [['text' => '...', 'page' => 1, 'x' => 100, 'y' => 150], ...]
     * @param string $outputFileName Nama file PDF output
     * @return string Path file PDF yang sudah dibuat (relative storage path)
     */
    public function generateWithNotes($sourcePdfPath, $notes, $outputFileName = 'annotated-pdf')
    {
        try {
            // Cek apakah file source ada
            if (!file_exists($sourcePdfPath)) {
                throw new \Exception("File PDF tidak ditemukan: $sourcePdfPath");
            }

            Log::info('Starting PDF generation from: ' . $sourcePdfPath);

            // Generate nama file unik
            $outputPath = 'pdf-output/' . $outputFileName . '-' . time() . '.pdf';
            $fullOutputPath = Storage::disk('public')->path($outputPath);

            // Buat directory jika belum ada
            $outputDir = dirname($fullOutputPath);
            if (!is_dir($outputDir)) {
                mkdir($outputDir, 0755, true);
                Log::info('Created directory: ' . $outputDir);
            }

            // Gunakan mPDF untuk menambah anotasi
            try {
                Log::info('Attempting with mPDF...');
                $this->addNotesWithMpdf($sourcePdfPath, $fullOutputPath, $notes);
                Log::info('PDF with annotations created using mPDF');
            } catch (\Exception $e) {
                Log::warning('mPDF failed: ' . $e->getMessage());
                // Fallback: copy original PDF
                Log::warning('Using fallback method - copying original PDF');
                copy($sourcePdfPath, $fullOutputPath);
            }

            // Simpan metadata catatan
            $this->saveNotesMetadata($fullOutputPath, $notes);
            
            // Simpan notes text file
            $this->saveNotesTextFile($fullOutputPath, $notes);

            Log::info('PDF generation completed successfully');

            return $outputPath;
        } catch (\Exception $e) {
            Log::error('Error in generateWithNotes: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Tambah anotasi ke PDF menggunakan mPDF
     * Import halaman dari PDF original, kemudian tambah text anotasi di atas
     */
    private function addNotesWithMpdf($sourcePdf, $outputPdf, $notes)
    {
        // Initialize mPDF
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'c',
            'format' => 'A4',
            'orientation' => 'P',
        ]);

        try {
            // Set source file
            $mpdf->SetSourceFile($sourcePdf);
            
            // Group notes by page
            $notesByPage = [];
            foreach ($notes as $note) {
                $page = intval($note['page'] ?? 1);
                if (!isset($notesByPage[$page])) {
                    $notesByPage[$page] = [];
                }
                $notesByPage[$page][] = $note;
            }

            // Get total pages
            $pageCount = $mpdf->SetSourceFile($sourcePdf);
            Log::info('PDF has ' . $pageCount . ' pages');

            // Process each page
            for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                $templateId = $mpdf->ImportPage($pageNum);
                $mpdf->UseTemplate($templateId);

                // Add notes for this page
                if (isset($notesByPage[$pageNum])) {
                    foreach ($notesByPage[$pageNum] as $index => $note) {
                        $this->drawNoteOnPage($mpdf, $note, $index + 1);
                    }
                    Log::info('Added ' . count($notesByPage[$pageNum]) . ' notes to page ' . $pageNum);
                }

                // Add new page if not last
                if ($pageNum < $pageCount) {
                    $mpdf->AddPage();
                }
            }

            // Output
            $mpdf->Output($outputPdf, 'F');
            Log::info('mPDF output saved to: ' . $outputPdf);

        } catch (\Exception $e) {
            Log::error('mPDF Error: ' . $e->getMessage());
            throw new \Exception('Failed to process PDF with mPDF: ' . $e->getMessage());
        }
    }

    /**
     * Draw single note on PDF page
     */
    private function drawNoteOnPage(&$mpdf, $note, $noteNumber)
    {
        // Get coordinates
        $x = intval($note['x'] ?? 50);
        $y = intval($note['y'] ?? 50);
        $text = $note['text'] ?? '';

        // Convert pixel coordinates to mm (approximate: 96 DPI = 25.4mm)
        // A4 is 210mm x 297mm
        // PDF default is usually 0,0 at top-left in page coordinates
        $x_mm = ($x / 96) * 25.4;
        $y_mm = ($y / 96) * 25.4;

        // Set font for note number circle
        $mpdf->SetFont('Arial', 'B', 12);
        $mpdf->SetTextColor(255, 100, 0);  // Orange text
        $mpdf->SetFillColor(255, 255, 0);  // Yellow background
        $mpdf->SetDrawColor(255, 165, 0);  // Orange border

        // Draw yellow circle with number (approximate circle using small rectangle)
        $circleSize = 4; // mm
        $mpdf->Circle($x_mm + 2, $y_mm + 2, 2, 'DF');
        
        // Add number in circle
        $mpdf->SetXY($x_mm, $y_mm);
        $mpdf->Cell($circleSize, $circleSize, $noteNumber, 0, 0, 'C', true);

        // Add note text nearby
        $mpdf->SetFont('Arial', '', 9);
        $mpdf->SetTextColor(0, 0, 0);  // Black text
        $mpdf->SetXY($x_mm + 6, $y_mm);
        $mpdf->MultiCell(40, 3, substr($text, 0, 50), 0, 'L');
    }


    /**
     * Simpan catatan dalam format text file yang readable
     */
    private function saveNotesTextFile($pdfPath, $notes)
    {
        $textPath = str_replace('.pdf', '-notes.txt', $pdfPath);
        
        $text = "╔════════════════════════════════════════════╗\n";
        $text .= "║          CATATAN PDF / ANNOTATIONS        ║\n";
        $text .= "╚════════════════════════════════════════════╝\n\n";
        
        $text .= "File PDF: " . basename($pdfPath) . "\n";
        $text .= "Tanggal: " . now()->format('d/m/Y H:i:s') . "\n";
        $text .= "Jumlah Catatan: " . count($notes) . "\n";
        $text .= str_repeat("─", 45) . "\n\n";
        
        foreach ($notes as $index => $note) {
            $text .= "CATATAN #" . ($index + 1) . "\n";
            $text .= "───────────────────────\n";
            $text .= "Teks     : " . $note['text'] . "\n";
            $text .= "Halaman  : " . ($note['page'] ?? 1) . "\n";
            $text .= "Posisi   : X=" . round($note['x'] ?? 0) . ", Y=" . round($note['y'] ?? 0) . "\n";
            $text .= "Waktu    : " . ($note['timestamp'] ?? '-') . "\n";
            $text .= "\n";
        }
        
        $text .= str_repeat("═", 45) . "\n";
        $text .= "Generated by Smart School PDF Annotation System\n";
        
        file_put_contents($textPath, $text);
        Log::info('Notes text file saved: ' . $textPath);
    }

    /**
     * Simpan metadata catatan
     */
    private function saveNotesMetadata($pdfPath, $notes)
    {
        $metaPath = str_replace('.pdf', '-notes.json', $pdfPath);
        
        $metadata = [
            'source_file' => basename($pdfPath),
            'generated_at' => now()->toIso8601String(),
            'notes_count' => count($notes),
            'notes' => $notes, // Include koordinat x, y, page
        ];

        file_put_contents($metaPath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Get PDF info dengan catatan
     */
    public function getPdfInfo($pdfPath)
    {
        $metaPath = str_replace('.pdf', '-notes.json', $pdfPath);

        if (file_exists($metaPath)) {
            return json_decode(file_get_contents($metaPath), true);
        }

        return null;
    }

    /**
     * Convert hex color ke RGB array
     */
    public function hexToRgb($hex)
    {
        $hex = str_replace('#', '', $hex);
        
        // Handle 3-char hex color
        if (strlen($hex) == 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return compact('r', 'g', 'b');
    }

    /**
     * Format catatan menjadi string yang readable
     */
    public function formatNotesForPrint($notes)
    {
        $output = "CATATAN PDF\n";
        $output .= str_repeat("=", 50) . "\n\n";

        foreach ($notes as $index => $note) {
            $output .= ($index + 1) . ". " . $note['text'] . "\n";
            if (isset($note['page'])) {
                $output .= "   Halaman: " . $note['page'] . "\n";
            }
            if (isset($note['timestamp'])) {
                $output .= "   Waktu: " . $note['timestamp'] . "\n";
            }
            $output .= "\n";
        }

        return $output;
    }
}
