<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorHTML;

class BarcodeController extends Controller
{
    public function print(Product $product)
    {
        $generator = new BarcodeGeneratorHTML();
        $barcode = $generator->getBarcode($product->barcode, BarcodeGeneratorHTML::TYPE_CODE_128);
        
        return view('barcode.print', [
            'product' => $product,
            'barcode' => $barcode
        ]);
    }
    
    public function download(Product $product)
    {
        $generator = new BarcodeGeneratorPNG();
        $barcode = $generator->getBarcode($product->barcode, BarcodeGeneratorPNG::TYPE_CODE_128, 3, 100);
        
        $fileName = 'barcode-' . $product->sku . '.png';
        
        return response($barcode)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }
    
    public function scan(Request $request)
    {
        $barcode = $request->input('barcode');
        
        $product = Product::where('barcode', $barcode)
            ->where('is_active', true)
            ->first();
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'retail_price' => $product->retail_price,
                'wholesale_price' => $product->wholesale_price,
                'current_stock' => $product->current_stock,
                'unit' => $product->unit->name,
                'category' => $product->category->name,
                'image_url' => $product->image_url,
            ]
        ]);
    }
}
