<?php

namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Core\CardTemplate;
use App\Models\Core\FontLibrary;
use App\Models\Std\Student;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;


class CardTemplateService
{
    use ResponderHelper;

    protected $model;
    protected $modelStudent;
    protected $fontLibrary;

    public function __construct()
    {
        $this->model = new CardTemplate();
        $this->modelStudent = new Student(); // modelStudent
        $this->fontLibrary = new FontLibrary();
    }

    public function fonts()
    {
        return $this->fontLibrary->all();    
    }

    public function index()
    {
        return $this->model->all();
    }

    public function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = [
                'name' => $request->name,
                'card_front' => null,
                'card_back' => null,
                'content_front' => "<div id='preview-edit-card-template-front'></div>",
                'content_back' => "<div id='preview-edit-card-template-back'></div>",
                'text_element_back' => null,
                'text_element_front' => null,
                'is_active' => false,
            ];
            $template = $this->model->create($payload);

            DB::commit();
            return $this->responseSuccess(201, 'Template berhasil dibuat', $template);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    public function show($id)
    {
        return $this->model->find($id);
    }

    public function update($request, $id)
    {
        try {
            $template = $this->model->find($id);
            $payload = $this->model->rawPayloadUpdate($request, $template);
            $template->update($payload); // Update template()

            return $this->responseSuccess(200, 'Preview generated successfully', $template);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }    
    }

    function uploadFont($request) 
    {
        try {
            $payload = $this->fontLibrary->rawPayloadInsert($request);
            $font = $this->fontLibrary->create($payload);

            return $this->responseSuccess(201, 'Font berhasil diupload', $font);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }    
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $template = $this->model->find($id);
            
            if (!$template) {
                return $this->responseFailed('Template tidak ditemukan', 404);
            }

            // Prevent deletion of active template
            if ($template->is_active) {
                return $this->responseFailed('Template aktif tidak dapat dihapus', 422);
            }

            // Delete background image if exists
            if ($template->background_path) {
                Storage::disk('public')->delete($template->background_path);
            }

            $template->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Template berhasil dihapus');
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    public function setActive($id)
    {
        try {
            DB::beginTransaction();

            // Deactivate all templates
            // $this->model->query()->update(['is_active' => false]);

            // Activate selected template
            $template = $this->model->find($id);
            if (!$template) {
                return $this->responseFailed('Template tidak ditemukan', 404);
            }

            $template->update(['is_active' => ($template->is_active) ? false : true]);

            DB::commit();
            return $this->responseSuccess(200, 'Template berhasil diaktifkan', $template);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    public function preview($id)
    {
        try {
            $template = $this->model->find($id);
            // dd($template);
            if (!$template) {
                throw new Exception("Template not found", 404);
            }
            return $this->print($template);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }    
    }

    public function print($template)
    {
        try {
            $students = $this->modelStudent
                ->with(['class', 'schoolInstitution', 'code'])
                // ->orderBy('full_name', 'asc')
                ->limit(5)
                ->get();
            // return $students;
            
            // Process each student to replace placeholders in template content
            // return $studentData;
            $renderStudentCard = [];
            foreach ($students as $key => $value) {
                $studentData = $this->replaceTemplateVariables($value, $template);
                $renderStudentCard[] = [
                    'front' => $this->renderStudentCard($studentData, $template->content_front),
                    'back' => $this->renderStudentCard($studentData, $template->content_back),
                ];
            }
            // return $renderStudentCard;
            
            $html = $this->generatePreviewHtml($renderStudentCard, $template);
            // $html .= $this->generatePreviewHtml($cardHtmlBack, $template);
            // Generate complete HTML with cards
            // return $html;
            // Use Browsershot if available, otherwise use built-in

            // $html = view('pages.core.card_template.preview', [
            //     'cardHtml' => $cardHtml,
            //     'cardTemplate' => $template,
            //     'fonts' => [],
            // ]);
            // return $html;
            // $html = $html->render();

            return $this->generatePdfWithBrowsershot($html);
            
        } catch (\Throwable $th) {
            return $this->responseFailed('Gagal generate PDF: ' . $th->getMessage(), 500);
        }
    }

    /**
     * Render single student card with template
     */
    private function renderStudentCard($student, $template)
    {
        $html = $template ?? '';
        
        // Replace all placeholders with actual data
        if (isset($student->template_variables)) {
            foreach ($student->template_variables as $placeholder => $value) {
                $html = str_replace($placeholder, $value, $html);
            }
        }

        // Ganti foto / QR / barcode berdasarkan nama file di src, apa pun atribut lain pada tag <img>
        // (editor menyimpan <img> dengan atribut style, jadi pencocokan string persis tidak akan pernah cocok)
        if (isset($student->card_images)) {
            $html = $this->replaceCardImages($html, $student->card_images);
        }
        
        return $html;
    }

    /**
     * Ganti src gambar placeholder (qr_code.png, barcode.png, avatar/user.png) dengan data URI milik siswa.
     * Atribut lain (style, width, height, dll.) dipertahankan.
     */
    private function replaceCardImages($html, array $images)
    {
        return preg_replace_callback('/<img\b[^>]*>/i', function ($match) use ($images) {
            $tag = $match[0];

            foreach ($images as $needle => $dataUri) {
                if (!$dataUri || stripos($tag, $needle) === false) {
                    continue;
                }

                $tag = preg_replace_callback('/(?<![\w-])src\s*=\s*(["\']).*?\1/is', function () use ($dataUri) {
                    return 'src="' . $dataUri . '"';
                }, $tag, 1);

                // template lama tanpa style: isi penuh kotak komponen
                if (stripos($tag, 'style=') === false) {
                    $tag = preg_replace('/<img\b/i', '<img style="display:block;width:100%;height:100%;object-fit:cover"', $tag, 1);
                }

                break;
            }

            return $tag;
        }, $html);
    }

    /**
     * Generate Preview HTML dengan background image sebagai base64
     */
    private function generatePreviewHtml($renderStudentCard, $cardTemplate)
    {
        return view('pages.core.card_template.preview', [
            'renderStudentCard' => $renderStudentCard,
            'template' => $cardTemplate,
            'fonts' => $this->fonts(),
        ])->render();
    }

    /**
     * Convert image file to data URI (base64)
     */
    private function imageToDataUri($imagePath)
    {
        try {
            // dibaca lewat ImageUploadService supaya tetap jalan bila foto berada di file server
            $fullPath = (string) $imagePath;
            $imageData = app(\App\Services\Core\ImageUploadService::class)->read($fullPath);
            if ($imageData === null) {
                Log::warning('Image file not found: ' . $fullPath);
                return '';
            }
            
            // Determine MIME type from file extension
            $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mimeTypes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
            ];
            
            $mimeType = $mimeTypes[$extension] ?? 'image/png';
            $dataUri = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
            
            Log::info('Image converted to data URI: ' . $fullPath);
            return $dataUri;
        } catch (\Throwable $th) {
            Log::error('Error converting image to data URI: ' . $th->getMessage());
            return '';
        }
    }

    /**
     * Replace template variables with student data
     */
    private function replaceTemplateVariables($student, $template)
    {
        // dd($student);
        // Prepare date format
        $issuedDate = now()->format('d/m/Y');
        $placeAndDateOfBirth = ($student->birth_place ?? '-') . ', ' . ($student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->format('d/m/Y') : '-');

        // Get student photo
        // Foto sebagai data URI: Chrome (Browsershot) tidak bisa memuat path filesystem / URL lokal aplikasi
        $studentPhoto = ($student->avatar ? $this->imageToDataUri($student->avatar) : '')
            ?: $this->imageToDataUri('avatar/user.png');

        // Generate QR code (using base64 to embed in HTML)
        $qrCode = $this->generateQRCode((string) $student->nisn) ?: $this->imageToDataUri('default/qr_code.png');
        // dd($qrCode);
        $barcode = $this->generateBarcode((string) $student->nisn) ?: $this->imageToDataUri('default/barcode.png');

        // Map all placeholders
        $variables = [
            '[student_name]' => e($student->name ?? '-'),
            '[nik]' => e($student->nik ?? '-'),
            '[nisn]' => e($student->nisn ?? '-'),
            '[nipd]' => e($student->nipd ?? '-'),
            '[gender]' => e($student->gender ?? '-'),
            '[religion]' => e($student->religion ?? '-'),
            '[address]' => e($student->addressLatest?->address ?? '-'),
            '[place_and_date_of_birth]' => e($placeAndDateOfBirth),
            '[class_name]' => e($student->classRoomLatest?->class?->name ?? '-'),
            '[phone_number]' => e($student->mobile ?? '-'),
            '[issued_date]' => $issuedDate,
            '[photo]' => $studentPhoto,
        ];

        // Store variables in student object for blade template
        $student->template_variables = $variables;

        // Gambar placeholder di template (dicocokkan lewat nama file) => data URI milik siswa
        $student->card_images = [
            'qr_code.png' => $qrCode,
            'barcode.png' => $barcode,
            'avatar/user.png' => $studentPhoto,
        ];
        
        return $student;
    }

    /**
     * Generate QR Code as base64 image
     * Note: Requires 'endroid/qr-code' package
     */
    private function generateQRCode($data)
    {
        try {
            if (class_exists('Endroid\QrCode\QrCode')) {
                $qrCode = new \Endroid\QrCode\QrCode($data);
                $writer = new \Endroid\QrCode\Writer\PngWriter();
                $result = $writer->write($qrCode);
                
                // Get string content from result
                $imageString = $result->getString();
                return 'data:image/png;base64,' . base64_encode($imageString);
            }
            return '';
        } catch (\Throwable $th) {
            return '';
        }
    }

    /**
     * Generate Barcode as base64 image
     * Note: Requires 'picqer/php-barcode-generator' package
     */
    private function generateBarcode($data)
    {
        try {
            if (class_exists('Picqer\Barcode\BarcodeGeneratorPNG')) {
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                $barcode = $generator->getBarcode($data, $generator::TYPE_CODE_128);
                return 'data:image/png;base64,' . base64_encode($barcode);
            }
            return '';
        } catch (\Throwable $th) {
            return '';
        }
    }

    /**
     * Generate PDF using Browsershot (requires npm packages: puppeteer/playwright)
     */
    private function generatePdfWithBrowsershot($html)
    {
        try {
            // Configure Browsershot dengan optimasi untuk image/background
            $browsershot = \Spatie\Browsershot\Browsershot::html($html)
                ->format('A4')
                ->margins(0, 0, 0, 0)
                // Pastikan JavaScript dijalankan sebelum render
                ->waitForNavigation()
                // Disable timeout yang terlalu singkat
                ->timeout(60)
                // Pastikan background images di-load
                ->setOption('waitUntil', 'networkidle2')
                // Optimasi rendering
                ->setOption('displayHeaderFooter', false)
                // Enable printing background
                ->setOption('printBackground', true);
            
            // Set Chrome path hanya jika env variable ada
            if (env('CHROME_PATH')) {
                $browsershot->setChromePath(env('CHROME_PATH'));
            }
            
            $pdf = $browsershot->pdf();

            // Store PDF - replace file lama, jangan cache
            $filename = 'preview-kartu-siswa.pdf';
            $filepath = 'preview/' . $filename;
            
            // Hapus file lama jika ada
            if (Storage::disk('public')->exists($filepath)) {
                Storage::disk('public')->delete($filepath);
            }
            
            // Simpan file baru
            Storage::disk('public')->put($filepath, $pdf);

            return [
                'status' => 'success',
                'code' => 200,
                'data' => [
                    'file' => $filename,
                    'path' => Storage::url($filepath)
                ]
            ];
        } catch (\Throwable $th) {
            throw new \Exception('Browsershot error: ' . $th->getMessage());
        }
    }

    
}