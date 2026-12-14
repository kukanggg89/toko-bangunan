<?php

namespace App\Http\Requests\Owner;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class ProductRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'variants' => ['required', 'array', 'min:1', 'max:200'],
            'variants.*.id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],
            'variants.*.brand' => ['nullable', 'string', 'max:100'],
            'variants.*.variant_name' => ['nullable', 'string', 'max:50'],
            'variants.*.unit' => ['required', 'string', 'max:20'],
            'variants.*.price' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'variants.*.min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['required', 'boolean'],
            'variants.*.calculator_basis' => ['nullable', Rule::in(['area', 'length', 'volume'])],
            'variants.*.capacity_per_unit' => ['nullable', 'numeric', 'gt:0', 'max:9999.999'],
            'variants.*.waste_percent' => ['nullable', 'integer', 'min:0', 'max:50'],
            'variants.*.color_code' => ['nullable', 'string', 'max:10'],
            'variants.*.color_hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'image_ids' => ['nullable', 'array', 'max:5'],
            'image_ids.*' => ['integer', 'distinct', Rule::exists('product_images', 'id')],
            'image_order' => ['nullable', 'array', 'max:5'],
            'image_order.*' => ['string', 'distinct', 'regex:/^(new:\d+|\d+)$/'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $variants = $this->input('variants', []);
            if (! is_array($variants)) {
                return;
            }

            $seen = [];
            foreach ($variants as $index => $variant) {
                if (! is_array($variant)) {
                    continue;
                }

                $brand = mb_strtolower(trim((string) ($variant['brand'] ?? '')));
                $variantName = mb_strtolower(trim((string) ($variant['variant_name'] ?? '')));
                $identity = $brand.'|'.$variantName;
                if (isset($seen[$identity])) {
                    $validator->errors()->add("variants.{$index}.variant_name", 'Merek dan nama varian ini sudah ada.');
                }
                $seen[$identity] = true;

                if (count($variants) > 1 && $brand === '' && $variantName === '') {
                    $validator->errors()->add("variants.{$index}.variant_name", 'Beri nama supaya varian bisa dibedakan.');
                }

                $basis = $variant['calculator_basis'] ?? null;
                $capacity = $variant['capacity_per_unit'] ?? null;
                if ($basis !== null && $basis !== '' && ($capacity === null || $capacity === '')) {
                    $validator->errors()->add("variants.{$index}.capacity_per_unit", 'Isi angka lebih dari 0.');
                }
                if (($basis === null || $basis === '') && $capacity !== null && $capacity !== '') {
                    $validator->errors()->add("variants.{$index}.capacity_per_unit", 'Pilih cara hitung dulu.');
                }
            }

            $imageCount = count($this->input('image_ids', []) ?: []) + count($this->file('photos', []) ?: []);
            if ($imageCount > 5) {
                $validator->errors()->add('photos', 'Maksimal 5 foto per produk.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.required' => 'Pilih kategori.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'variants.required' => 'Tambahkan minimal satu varian.',
            'variants.*.unit.required' => 'Pilih satuan.',
            'variants.*.price.required' => 'Isi harga dalam rupiah, tanpa titik.',
            'variants.*.price.integer' => 'Isi harga dalam rupiah, tanpa titik.',
            'variants.*.price.min' => 'Harga minimal Rp1.',
            'variants.*.min_stock.required' => 'Isi angka 0 atau lebih.',
            'variants.*.min_stock.integer' => 'Isi angka 0 atau lebih.',
            'variants.*.initial_stock.integer' => 'Isi angka 0 atau lebih.',
            'variants.*.capacity_per_unit.numeric' => 'Isi angka lebih dari 0.',
            'variants.*.capacity_per_unit.gt' => 'Isi angka lebih dari 0.',
            'variants.*.waste_percent.integer' => 'Isi 0 sampai 50.',
            'variants.*.waste_percent.max' => 'Isi 0 sampai 50.',
            'photos.*.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
