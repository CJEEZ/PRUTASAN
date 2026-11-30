<?php

namespace App\Support;

use App\Models\Product;

class ArindoMessageContext
{
    public static function fromProduct(Product $product): array
    {
        return [
            'name' => $product->name,
            'image' => $product->thumbnail
                ? asset('storage/' . $product->thumbnail)
                : ($product->image_url ?: null),
            'description' => $product->description,
            'price' => $product->price !== null ? number_format((float) $product->price, 2) : null,
            'category' => $product->category?->name,
            'stock' => $product->stock,
            'unit' => $product->unit,
            'status' => $product->arindo_status ? str_replace('_', ' ', ucfirst($product->arindo_status)) : null,
            'loan_amount' => $product->loan_amount !== null ? number_format((float) $product->loan_amount, 2) : null,
            'term_years' => $product->term_years,
            'location' => $product->location,
            'postal_code' => $product->postal_code,
            'map_location' => $product->map_location,
            'crop_yield_description' => $product->crop_yield_description,
            'expiration_date' => $product->expiration_date?->format('M d, Y'),
            'verified_at' => $product->arindo_verified_at?->format('M d, Y'),
            'land_photos' => array_values(array_filter($product->land_photo_urls ?? [])),
            'soil_report_url' => $product->soil_report_url,
            'legal_document_url' => $product->legal_document_url,
        ];
    }
}
