<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Models\Outlet;
use App\Models\ReturnSale;
use App\Models\ReturnItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class POSController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'unit'])
            ->where('is_active', true)
            ->where('current_stock', '>', 0)
            ->get();
        
        $customers = Customer::where('is_active', true)->get();
        
        return view('pos.index', compact('products', 'customers'));
    }

    public function searchProducts(Request $request)
    {
        $search = $request->get('search');
        
        $products = Product::with(['category', 'unit'])
            ->where('is_active', true)
            ->where('current_stock', '>', 0)
            ->where(function($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%")
                      ->orWhere('barcode', 'like', "%{$search}%");
            })
            ->get();
            
        return response()->json($products);
    }

    public function processSale(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
            'outlet_id' => 'nullable|exists:outlets,id',
            'subtotal' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'customer_discount_amount' => 'nullable|numeric|min:0',
            'manual_discount_amount' => 'nullable|numeric|min:0',
            'customer_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'manual_discount_percentage' => 'nullable|numeric|min:0|max:75',
            'tax_amount' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'change_amount' => 'nullable|numeric|min:0',
            'payments' => 'required|array|min:1',
            'payments.*.method' => 'required|in:cash,qris,ewallet,transfer,card',
            'payments.*.amount' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        
        try {
            // Create sale with retry mechanism for duplicate invoice
            $maxRetries = 3;
            $retryCount = 0;
            $sale = null;
            
            while ($retryCount < $maxRetries && !$sale) {
                try {
                    $sale = Sale::create([
                        'invoice_number' => Sale::generateInvoiceNumber(),
                        'customer_id' => $request->customer_id,
                        'outlet_id' => $request->outlet_id ?? 1,
                        'user_id' => Auth::id(),
                        'subtotal' => $request->subtotal,
                        'discount_amount' => $request->discount_amount ?? 0,
                        'customer_discount_amount' => $request->customer_discount_amount ?? 0,
                        'manual_discount_amount' => $request->manual_discount_amount ?? 0,
                        'customer_discount_percentage' => $request->customer_discount_percentage ?? 0,
                        'manual_discount_percentage' => $request->manual_discount_percentage ?? 0,
                        'tax_amount' => $request->tax_amount ?? 0,
                        'total_amount' => $request->total_amount,
                        'paid_amount' => $request->paid_amount,
                        'change_amount' => $request->change_amount ?? 0,
                        'status' => 'completed',
                        'notes' => $request->notes,
                        'sale_date' => now(),
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    if ($e->errorInfo[1] == 1062) { // Duplicate entry error
                        $retryCount++;
                        if ($retryCount >= $maxRetries) {
                            throw new \Exception('Unable to generate unique invoice number after ' . $maxRetries . ' attempts');
                        }
                        // Sleep for a microsecond to avoid immediate retry
                        usleep(1000);
                    } else {
                        throw $e;
                    }
                }
            }

            // Create sale items and update stock
            foreach ($request->items as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'total_price' => $item['total_price'],
                ]);

                // Update stock and record movement
                StockMovement::recordMovement(
                    $item['product_id'],
                    $request->outlet_id ?? 1,
                    'out',
                    $item['quantity'],
                    'sale_' . $sale->id,
                    'Sale transaction'
                );
            }

            // Create payments
            foreach ($request->payments as $payment) {
                Payment::create([
                    'sale_id' => $sale->id,
                    'payment_method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'reference_number' => $payment['reference'] ?? null,
                    'notes' => $payment['notes'] ?? null,
                ]);
            }

            // Add loyalty points if customer is member
            if ($request->customer_id) {
                $customer = Customer::find($request->customer_id);
                if ($customer && $customer->is_member) {
                    $points = floor($request->total_amount / 10000); // 1 point per 10k
                    $customer->addLoyaltyPoints($points);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sale completed successfully',
                'sale' => $sale->load(['saleItems.product', 'customer', 'payments'])
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process sale: ' . $e->getMessage()
            ], 500);
        }
    }

    public function printReceipt($saleId)
    {
        try {
            $sale = Sale::with(['saleItems.product', 'customer', 'outlet', 'payments', 'user'])
                       ->findOrFail($saleId);
            
            return view('pos.receipt', compact('sale'));
        } catch (\Exception $e) {
            return response()->view('errors.404', [
                'message' => 'Receipt not found: ' . $e->getMessage()
            ], 404);
        }
    }
    
    public function addCustomer(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255|unique:customers,email',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'is_member' => 'boolean'
        ]);

        try {
            $customer = Customer::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'is_member' => $request->is_member ?? false,
                'loyalty_points' => 0,
                'member_discount' => ($request->is_member ?? false) ? 5.00 : 0.00,
                'is_active' => true
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Customer added successfully',
                'customer' => $customer
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add customer: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getCustomers()
    {
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'is_member', 'loyalty_points']);
            
        return response()->json([
            'success' => true,
            'customers' => $customers
        ]);
    }

    public function searchCustomers(Request $request)
    {
        $search = $request->get('search', '');
        
        $customers = Customer::where('is_active', true)
            ->where(function($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'phone', 'email', 'is_member', 'loyalty_points']);
            
        return response()->json([
            'success' => true,
            'customers' => $customers
        ]);
    }

    public function salesHistory(Request $request)
    {
        $date = $request->get('date', now()->format('Y-m-d'));
        $cashierId = Auth::id(); // Hanya tampilkan sales dari kasir yang login
        
        $sales = Sale::with(['customer', 'saleItems.product', 'payments'])
            ->whereDate('sale_date', $date)
            ->where('user_id', $cashierId) // Filter berdasarkan kasir
            ->where('is_settled', false) // Hanya tampilkan yang belum di-settle
            ->where('status', 'completed')
            ->orderBy('sale_date', 'desc')
            ->get();

        $summary = [
            'total_sales' => $sales->sum('total_amount'),
            'total_transactions' => $sales->count(),
            'cash_sales' => $sales->filter(function($sale) {
                return $sale->payments->where('payment_method', 'cash')->count() > 0;
            })->sum('total_amount'),
            'digital_sales' => $sales->filter(function($sale) {
                return $sale->payments->whereIn('payment_method', ['qris', 'ewallet', 'card', 'transfer'])->count() > 0;
            })->sum('total_amount'),
        ];

        return response()->json([
            'success' => true,
            'date' => $date,
            'cashier' => Auth::user()->name,
            'sales' => $sales,
            'summary' => $summary
        ]);
    }

    public function settleSale(Request $request)
    {
        $request->validate([
            'sale_ids' => 'required|array',
            'sale_ids.*' => 'exists:sales,id',
            'notes' => 'nullable|string|max:500'
        ]);

        try {
            $cashierId = Auth::id();
            $settledCount = 0;

            foreach ($request->sale_ids as $saleId) {
                $sale = Sale::where('id', $saleId)
                    ->where('user_id', $cashierId) // Pastikan hanya bisa settle sales sendiri
                    ->where('is_settled', false)
                    ->where('status', 'completed')
                    ->first();

                if ($sale) {
                    $sale->update([
                        'is_settled' => true,
                        'settled_at' => now(),
                        'settled_by' => $cashierId,
                        'settlement_notes' => $request->notes ?? 'Settled by cashier from POS',
                    ]);
                    $settledCount++;
                }
            }

            if ($settledCount > 0) {
                return response()->json([
                    'success' => true,
                    'message' => "Successfully settled {$settledCount} sales",
                    'settled_count' => $settledCount
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No sales were settled. Sales may already be settled or not belong to you.',
                ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to settle sales: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function searchInvoice(Request $request)
    {
        $invoice = $request->get('invoice');
        
        $sale = Sale::with(['saleItems.product', 'customer'])
            ->where('invoice_number', $invoice)
            ->first();
        
        if (!$sale) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'sale' => $sale
        ]);
    }
    
    public function processReturn(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.return_quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric',
            'items.*.condition' => 'required|in:good,damaged',
            'reason' => 'required|string',
            'refund_method' => 'required|in:cash,transfer,store_credit',
            'refund_amount' => 'required|numeric|min:0',
        ]);
        
        try {
            DB::beginTransaction();
            
            $sale = Sale::findOrFail($request->sale_id);
            
            // Generate return number
            $returnNumber = 'RET-' . now()->format('YmdHis') . '-' . rand(100, 999);
            
            // Create return sale
            $returnSale = ReturnSale::create([
                'return_number' => $returnNumber,
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'outlet_id' => $sale->outlet_id,
                'user_id' => auth()->id(),
                'return_date' => now(),
                'reason' => $request->reason,
                'total_amount' => $request->refund_amount,
                'refund_method' => $request->refund_method,
                'status' => 'completed'
            ]);
            
            // Process each return item
            foreach ($request->items as $item) {
                // Create return item
                ReturnItem::create([
                    'return_sale_id' => $returnSale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['return_quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['return_quantity'] * $item['unit_price'],
                    'condition' => $item['condition']
                ]);
                
                // Update product stock based on condition
                $product = Product::find($item['product_id']);
                
                if ($item['condition'] === 'good') {
                    // Return to stock
                    $product->current_stock += $item['return_quantity'];
                    $product->save();
                    
                    // Create stock movement
                    StockMovement::create([
                        'product_id' => $item['product_id'],
                        'type' => 'return_good',
                        'quantity' => $item['return_quantity'],
                        'reference_type' => 'return_sale',
                        'reference_id' => $returnSale->id,
                        'notes' => 'Return in good condition - ' . $returnNumber,
                        'user_id' => auth()->id()
                    ]);
                } else {
                    // Damaged - don't return to stock
                    StockMovement::create([
                        'product_id' => $item['product_id'],
                        'type' => 'return_damaged',
                        'quantity' => $item['return_quantity'],
                        'reference_type' => 'return_sale',
                        'reference_id' => $returnSale->id,
                        'notes' => 'Return damaged - not added to stock - ' . $returnNumber,
                        'user_id' => auth()->id()
                    ]);
                }
            }
            
            // Create refund payment record
            Payment::create([
                'sale_id' => $sale->id,
                'payment_method' => 'refund',
                'amount' => -$request->refund_amount, // Negative for refund
                'reference_number' => $returnNumber,
                'payment_date' => now()
            ]);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'return' => $returnSale,
                'message' => 'Return processed successfully'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error processing return: ' . $e->getMessage()
            ], 500);
        }
    }
}
