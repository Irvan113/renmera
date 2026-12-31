<?php

namespace App\Services;

use App\Models\ShopSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    /**
     * Data toko yang dipakai pada semua dokumen PDF.
     */
    public function shopData(): array
    {
        return [
            'name' => ShopSetting::get('shop_name', 'CinemaGear Hub'),
            'address' => ShopSetting::get('address', ''),
            'phone_number' => ShopSetting::get('phone_number', ''),
            'whatsapp_number' => ShopSetting::get('whatsapp_number', ''),
            'instagram_account' => ShopSetting::get('instagram_account', ''),
            'logo_data' => $this->logoDataUri(),
            'invoice_terms' => ShopSetting::get('invoice_terms', ''),
        ];
    }

    /**
     * Render sebuah view menjadi unduhan PDF.
     */
    public function download(string $view, array $data, string $filename): Response
    {
        return $this->make($view, $data)->download($filename);
    }

    /**
     * Berkas yang sama dengan unduhan, dibuka di browser beserta dialog cetaknya.
     */
    public function print(string $view, array $data, string $filename): Response
    {
        $pdf = $this->make($view, $data);
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->javascript('this.print(true);');

        return $pdf->stream($filename);
    }

    private function make(string $view, array $data): DomPdf
    {
        return Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false);
    }

    /**
     * Ubah logo toko menjadi data URI agar bisa disematkan dompdf tanpa
     * bergantung pada koneksi internet atau URL publik.
     */
    private function logoDataUri(): ?string
    {
        $logo = ShopSetting::get('logo_url');

        if (! $logo) {
            return null;
        }

        $logo = trim($logo);

        // Logo berupa URL eksternal tidak diambil (dompdf remote dimatikan).
        if (preg_match('#^https?://#i', $logo)) {
            return null;
        }

        $path = null;

        if (str_starts_with($logo, '/storage/')) {
            $relative = substr($logo, strlen('/storage/'));

            if (Storage::disk('public')->exists($relative)) {
                $path = Storage::disk('public')->path($relative);
            }
        } elseif (str_starts_with($logo, '/')) {
            $candidate = public_path(ltrim($logo, '/'));

            if (is_file($candidate)) {
                $path = $candidate;
            }
        }

        if ($path === null || ! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }
}
