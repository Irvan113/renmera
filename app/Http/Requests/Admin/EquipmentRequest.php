<?php

namespace App\Http\Requests\Admin;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class EquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * SRS 6.1-d: nama maks 50, kategori dari tabel, deskripsi maks 1.000,
     * harga 12 jam tidak melebihi 24 jam, foto 1-20 dengan format & ukuran.
     */
    public function rules(): array
    {
        $isUpdate = $this->route('product') !== null;

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', ...ValidationRules::GEAR_NAME],
            'brand' => ['nullable', 'string', 'max:100'],
            'model_code' => ['nullable', 'string', 'max:100'],
            'specifications' => ['nullable', 'string'],
            'description' => ['required', 'string', 'max:1000'],
            'price_full_day' => ['required', 'numeric', 'gt:0'],
            'price_half_day' => ['required', 'numeric', 'gt:0', 'lte:price_full_day'],
            'total_stock' => ['required', 'integer', 'min:1'],
            'is_available' => ['boolean'],

            // Minimal 1 foto (unggahan baru atau URL media) dan maksimal 20.
            'images' => array_filter([
                $isUpdate ? 'nullable' : 'required_without:image_urls',
                'array',
                'max:20',
            ]),
            'images.*' => ValidationRules::IMAGE,
            'image_urls' => ['nullable', 'array', 'max:20'],
            'image_urls.*' => ['nullable', 'string'],
            'primary_image_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Nama peralatan hanya boleh berisi huruf, angka, spasi, dan tanda hubung.',
            'name.max' => 'Nama peralatan maksimal 50 karakter.',
            'description.required' => 'Deskripsi detail wajib diisi.',
            'description.max' => 'Deskripsi detail maksimal 1.000 karakter.',
            'price_full_day.gt' => 'Harga per hari harus lebih dari 0.',
            'price_half_day.gt' => 'Harga per setengah hari harus lebih dari 0.',
            'price_half_day.lte' => 'Harga per setengah hari tidak boleh lebih besar daripada harga per hari.',
            'images.required_without' => 'Foto peralatan wajib diunggah minimal 1 foto.',
            'images.max' => 'Jumlah foto peralatan maksimal 20.',
            'images.*.image' => 'Berkas foto harus berupa gambar.',
            'images.*.uploaded' => 'Foto gagal diunggah. Coba gunakan berkas yang lebih kecil.',
            'brand.max' => 'Brand maksimal 100 karakter.',
            'model_code.max' => 'Kode unit maksimal 100 karakter.',
            'total_stock.min' => 'Jumlah stok minimal 1 unit.',
            'images.*.mimes' => 'Foto harus berformat .jpg, .jpeg, atau .png.',
            'images.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }
}
