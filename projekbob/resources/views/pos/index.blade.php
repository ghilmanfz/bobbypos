@extends('pos.layout')

@section('content')
<div class="max-w-7xl mx-auto px-4" x-data="posApp()" x-init="init()">
    
    <!-- Header Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-shopping-cart text-xl"></i>
                </div>
                <div class="ml-4">
                    <h2 class="text-sm font-medium text-gray-600">Items in Cart</h2>
                    <p class="text-2xl font-semibold text-gray-900" x-text="cartItems.length"></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-money-bill text-xl"></i>
                </div>
                <div class="ml-4">
                    <h2 class="text-sm font-medium text-gray-600">Total Amount</h2>
                    <p class="text-2xl font-semibold text-gray-900" x-text="formatCurrency(totalAmount)"></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-percentage text-xl"></i>
                </div>
                <div class="ml-4">
                    <h2 class="text-sm font-medium text-gray-600">Total Discount</h2>
                    <p class="text-2xl font-semibold text-gray-900" x-text="formatCurrency(totalDiscountAmount)"></p>
                </div>    
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-receipt text-xl"></i>
                </div>
                <div class="ml-4">
                    <h2 class="text-sm font-medium text-gray-600">Tax (11%)</h2>
                    <p class="text-2xl font-semibold text-gray-900" x-text="formatCurrency(taxAmount)"></p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Products Section -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900">Products</h2>
                        <div class="flex space-x-2">
                            <!-- Search Bar -->
                            <div class="relative">
                                <input 
                                    type="text" 
                                    x-model="searchQuery"
                                    @input="searchProducts"
                                    @keydown.enter="handleBarcodeInput"
                                    placeholder="Search products, SKU, or scan barcode..."
                                    class="w-80 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    ref="searchInput"
                                >
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-search text-gray-400"></i>
                                </div>
                            </div>
                            <!-- Barcode Scanner Button -->
                            <button 
                                @click="focusSearchInput"
                                class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg"
                                title="Ready to scan barcode"
                            >
                                <i class="fas fa-barcode mr-2"></i>Scan
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Products Grid -->
                <div class="p-6">
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                        <template x-for="product in displayProducts" :key="product.id">
                            <div 
                                @click="addToCart(product)"
                                class="border border-gray-200 rounded-lg p-4 hover:shadow-md cursor-pointer transition-shadow"
                                :class="product.current_stock <= product.min_stock ? 'border-red-300 bg-red-50' : 'hover:border-blue-300'"
                            >
                                <div class="aspect-square bg-gray-100 rounded-lg mb-3 flex items-center justify-center">
                                    <img 
                                        x-show="product.image" 
                                        :src="'/storage/' + product.image" 
                                        :alt="product.name"
                                        class="w-full h-full object-cover rounded-lg"
                                    >
                                    <i x-show="!product.image" class="fas fa-box text-4xl text-gray-400"></i>
                                </div>
                                <h3 class="font-medium text-gray-900 text-sm mb-1" x-text="product.name"></h3>
                                <p class="text-xs text-gray-500 mb-2" x-text="product.sku"></p>
                                <div class="flex justify-between items-center">
                                    <span class="text-lg font-semibold text-blue-600" x-text="formatCurrency(product.retail_price)"></span>
                                    <span 
                                        class="text-xs px-2 py-1 rounded-full"
                                        :class="product.current_stock <= product.min_stock ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'"
                                        x-text="product.current_stock + ' ' + product.unit.symbol"
                                    ></span>
                                </div>
                            </div>
                        </template>
                    </div>
                    
                    <!-- No products found -->
                    <div x-show="displayProducts.length === 0" class="text-center py-12">
                        <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No products found</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cart & Checkout Section -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900">Shopping Cart</h2>
                        <div class="flex space-x-2">
                            <button 
                                @click="openReturnModal"
                                class="text-sm bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded"
                                title="Return/Refund"
                            >
                                <i class="fas fa-undo mr-1"></i>Return
                            </button>
                            <button 
                                @click="clearCart"
                                x-show="cartItems.length > 0"
                                class="text-sm text-red-600 hover:text-red-800"
                            >
                                Clear All
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Cart Items -->
                <div class="p-6">
                    <div x-show="cartItems.length === 0" class="text-center py-8">
                        <i class="fas fa-shopping-cart text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Cart is empty</p>
                    </div>
                    
                    <div class="space-y-4" x-show="cartItems.length > 0">
                        <template x-for="(item, index) in cartItems" :key="index">
                            <div class="flex items-center justify-between p-3 border border-gray-200 rounded-lg">
                                <div class="flex-1">
                                    <h4 class="font-medium text-sm" x-text="item.name"></h4>
                                    <p class="text-xs text-gray-500" x-text="formatCurrency(item.unit_price)"></p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button 
                                        @click="updateCartItemQuantity(index, item.quantity - 1)"
                                        class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs"
                                    >
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <span class="w-8 text-center text-sm" x-text="item.quantity"></span>
                                    <button 
                                        @click="updateCartItemQuantity(index, item.quantity + 1)"
                                        class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs"
                                    >
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button 
                                        @click="removeFromCart(index)"
                                        class="ml-2 text-red-600 hover:text-red-800"
                                    >
                                        <i class="fas fa-trash text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                
                <!-- Customer Selection -->
                <div class="px-6 py-4 border-t border-gray-200" x-show="cartItems.length > 0">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Customer (Optional)</label>
                    <div class="flex gap-2 mb-2">
                        <select x-model="selectedCustomer" @change="updateCustomerDiscount" class="flex-1 border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">Walk-in Customer (Non Member)</option>
                            <template x-for="customer in customers" :key="customer.id">
                                <option :value="customer.id" x-text="customer.name + (customer.is_member ? ' ⭐ Member' : '')"></option>
                            </template>
                        </select>
                        <button 
                            @click="openCustomerModal"
                            class="bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded-lg whitespace-nowrap"
                            title="Add New Customer"
                        >
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <button 
                        x-show="selectedCustomer"
                        @click="selectedCustomer = ''; updateCustomerDiscount()"
                        class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm"
                    >
                        <i class="fas fa-times mr-2"></i>Kosongkan Customer
                    </button>
                    <!-- Customer Discount Display -->
                    <div x-show="customerDiscountAmount > 0" class="mt-2 text-sm text-green-600">
                        <i class="fas fa-star mr-1"></i>
                        Member discount: <span x-text="formatCurrency(customerDiscountAmount)"></span>
                    </div>
                </div>
                
                <!-- Order Summary -->
                <div class="px-6 py-4 border-t border-gray-200" x-show="cartItems.length > 0">
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span x-text="formatCurrency(subtotal)"></span>
                        </div>
                        <div x-show="customerDiscountAmount > 0" class="flex justify-between text-green-600">
                            <span><i class="fas fa-star mr-1"></i>Member Discount</span>
                            <span x-text="'-' + formatCurrency(customerDiscountAmount)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Tax (11%)</span>
                            <span x-text="formatCurrency(taxAmount)"></span>
                        </div>
                        <div class="flex justify-between font-semibold text-lg border-t pt-2">
                            <span>Total</span>
                            <span x-text="formatCurrency(totalAmount)"></span>
                        </div>
                    </div>
                </div>
                
                <!-- Checkout Button -->
                <div class="p-6 border-t border-gray-200" x-show="cartItems.length > 0">
                    <button 
                        @click="openPaymentModal"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg"
                    >
                        <i class="fas fa-credit-card mr-2"></i>
                        Checkout - <span x-text="formatCurrency(totalAmount)"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div 
        x-show="showPaymentModal" 
        x-cloak
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    >
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Payment</h3>
                <button @click="closePaymentModal" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4">
                <p class="text-2xl font-bold text-center py-4 bg-gray-100 rounded-lg">
                    Total: <span x-text="formatCurrency(totalAmount)"></span>
                </p>
            </div>
            
            <!-- Payment Methods -->
            <div class="grid grid-cols-2 gap-2 mb-4">
                <button 
                    @click="selectPaymentMethod('cash')"
                    :class="paymentMethod === 'cash' ? 'bg-blue-600 text-white' : 'bg-gray-100'"
                    class="p-3 rounded-lg text-center"
                >
                    <i class="fas fa-money-bill mb-1"></i>
                    <div class="text-xs">Cash</div>
                </button>
                <button 
                    @click="selectPaymentMethod('qris')"
                    :class="paymentMethod === 'qris' ? 'bg-blue-600 text-white' : 'bg-gray-100'"
                    class="p-3 rounded-lg text-center"
                >
                    <i class="fas fa-qrcode mb-1"></i>
                    <div class="text-xs">QRIS</div>
                </button>
                <button 
                    @click="selectPaymentMethod('ewallet')"
                    :class="paymentMethod === 'ewallet' ? 'bg-blue-600 text-white' : 'bg-gray-100'"
                    class="p-3 rounded-lg text-center"
                >
                    <i class="fas fa-mobile-alt mb-1"></i>
                    <div class="text-xs">E-Wallet</div>
                </button>
                <button 
                    @click="selectPaymentMethod('card')"
                    :class="paymentMethod === 'card' ? 'bg-blue-600 text-white' : 'bg-gray-100'"
                    class="p-3 rounded-lg text-center"
                >
                    <i class="fas fa-credit-card mb-1"></i>
                    <div class="text-xs">Card</div>
                </button>
            </div>
            
            <!-- Cash Payment Input -->
            <div x-show="paymentMethod === 'cash'" class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Cash Amount</label>
                <input 
                    type="number" 
                    x-model="cashAmount"
                    @input="calculateChange"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2"
                    placeholder="Enter cash amount"
                >
                <div x-show="changeAmount > 0" class="mt-2 p-2 bg-green-100 rounded-lg">
                    <span class="text-sm text-green-800">
                        Change: <span x-text="formatCurrency(changeAmount)"></span>
                    </span>
                </div>
            </div>
            
            <!-- Reference Number Input for Digital Payments -->
            <div x-show="paymentMethod !== 'cash'" class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Reference Number</label>
                <input 
                    type="text" 
                    x-model="referenceNumber"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2"
                    placeholder="Enter reference number"
                >
            </div>
            
            <!-- Notes Input -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                <textarea 
                    x-model="saleNotes"
                    rows="2"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2"
                    placeholder="Add notes for this transaction..."
                ></textarea>
            </div>
            
            <!-- Process Payment Button -->
            <div class="flex space-x-3">
                <button 
                    @click="closePaymentModal"
                    class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 px-4 rounded-lg"
                >
                    Cancel
                </button>
                <button 
                    @click="processSale"
                    :disabled="!canProcessPayment"
                    :class="canProcessPayment ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-400 cursor-not-allowed'"
                    class="flex-1 text-white py-2 px-4 rounded-lg"
                >
                    <span x-show="!processing">Complete Sale</span>
                    <span x-show="processing">Processing...</span>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Success Modal -->
    <div 
        x-show="showSuccessModal" 
        x-cloak
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    >
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4">
                    <i class="fas fa-check text-green-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Sale Completed!</h3>
                <p class="text-sm text-gray-500 mb-4">
                    Invoice: <span x-text="lastSale?.invoice_number"></span>
                </p>
                <div class="flex space-x-3">
                    <button 
                        @click="printReceipt"
                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg"
                    >
                        <i class="fas fa-print mr-2"></i>Print Receipt
                    </button>
                    <button 
                        @click="newSale"
                        class="flex-1 bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg"
                    >
                        <i class="fas fa-plus mr-2"></i>New Sale
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Customer Modal -->
    <div 
        x-show="showCustomerModal" 
        x-cloak
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    >
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Add New Customer</h3>
                <button @click="closeCustomerModal" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form @submit.prevent="saveCustomer">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
                        <input 
                            type="text" 
                            x-model="newCustomer.name"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2"
                            placeholder="Customer name"
                            required
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <input 
                            type="text" 
                            x-model="newCustomer.phone"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2"
                            placeholder="Phone number"
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input 
                            type="email" 
                            x-model="newCustomer.email"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2"
                            placeholder="Email address"
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea 
                            x-model="newCustomer.address"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2"
                            placeholder="Customer address"
                            rows="2"
                        ></textarea>
                    </div>
                    
                    <div class="flex items-center">
                        <input 
                            type="checkbox" 
                            x-model="newCustomer.is_member"
                            class="h-4 w-4 text-blue-600 border-gray-300 rounded"
                            id="is_member"
                        >
                        <label for="is_member" class="ml-2 text-sm text-gray-700">
                            Make this customer a member
                        </label>
                    </div>
                </div>
                
                <div class="flex space-x-3 mt-6">
                    <button 
                        type="button"
                        @click="closeCustomerModal"
                        class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 px-4 rounded-lg"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        :disabled="customerProcessing"
                        :class="customerProcessing ? 'bg-gray-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
                        class="flex-1 text-white py-2 px-4 rounded-lg"
                    >
                        <span x-show="!customerProcessing">Add Customer</span>
                        <span x-show="customerProcessing">Adding...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Return/Refund Modal -->
    <div 
        x-show="showReturnModal" 
        x-cloak
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    >
        <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Return / Refund</h3>
                <button @click="closeReturnModal" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <!-- Search Invoice -->
            <div class="mb-4" x-show="!returnSale">
                <label class="block text-sm font-medium text-gray-700 mb-2">Invoice Number</label>
                <div class="flex space-x-2">
                    <input 
                        type="text" 
                        x-model="returnInvoiceNumber"
                        @keydown.enter="searchInvoice"
                        class="flex-1 border border-gray-300 rounded-lg px-3 py-2"
                        placeholder="Enter invoice number..."
                    >
                    <button 
                        @click="searchInvoice"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg"
                    >
                        <i class="fas fa-search mr-2"></i>Search
                    </button>
                </div>
            </div>
            
            <!-- Sale Details -->
            <div x-show="returnSale" class="space-y-4">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <span class="text-gray-600">Invoice:</span>
                            <span class="font-semibold ml-2" x-text="returnSale?.invoice_number"></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Date:</span>
                            <span class="ml-2" x-text="returnSale ? new Date(returnSale.sale_date).toLocaleString() : ''"></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Customer:</span>
                            <span class="ml-2" x-text="returnSale?.customer?.name || 'Walk-in'"></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Total Amount:</span>
                            <span class="font-semibold ml-2" x-text="formatCurrency(returnSale?.total_amount || 0)"></span>
                        </div>
                    </div>
                </div>
                
                <!-- Return Items -->
                <div>
                    <h4 class="font-medium mb-2">Select Items to Return</h4>
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        <template x-for="(item, index) in returnItems" :key="index">
                            <div class="flex items-center justify-between border p-3 rounded-lg">
                                <div class="flex-1">
                                    <div class="font-medium" x-text="item.product_name"></div>
                                    <div class="text-sm text-gray-600">
                                        <span x-text="'Qty: ' + item.original_quantity"></span>
                                        <span class="mx-2">•</span>
                                        <span x-text="formatCurrency(item.unit_price) + ' each'"></span>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <div>
                                        <label class="text-xs text-gray-600">Return Qty</label>
                                        <input 
                                            type="number" 
                                            x-model.number="item.return_quantity"
                                            :max="item.original_quantity"
                                            min="0"
                                            class="w-20 border border-gray-300 rounded px-2 py-1 text-sm"
                                        >
                                    </div>
                                    <div>
                                        <label class="text-xs text-gray-600">Condition</label>
                                        <select 
                                            x-model="item.condition"
                                            class="border border-gray-300 rounded px-2 py-1 text-sm"
                                        >
                                            <option value="good">Good</option>
                                            <option value="damaged">Damaged</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                
                <!-- Return Details -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
                        <textarea 
                            x-model="returnReason"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2"
                            placeholder="Reason for return..."
                            rows="2"
                        ></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Refund Method</label>
                        <select 
                            x-model="refundMethod"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2"
                        >
                            <option value="cash">Cash</option>
                            <option value="transfer">Transfer</option>
                            <option value="store_credit">Store Credit</option>
                        </select>
                        <div class="mt-2 p-2 bg-blue-50 rounded text-sm">
                            <span class="text-gray-600">Refund Amount:</span>
                            <span class="font-semibold ml-2" x-text="formatCurrency(returnRefundAmount)"></span>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="flex space-x-3 mt-4">
                    <button 
                        @click="processReturn"
                        :disabled="returnRefundAmount === 0"
                        class="flex-1 bg-orange-500 hover:bg-orange-600 text-white py-2 px-4 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <i class="fas fa-undo mr-2"></i>Process Return
                    </button>
                    <button 
                        @click="closeReturnModal"
                        class="bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 px-4 rounded-lg"
                    >
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sales History Modal -->
    <div 
        x-show="showSalesHistoryModal" 
        x-cloak
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    >
        <div class="bg-white rounded-lg p-6 w-full max-w-7xl mx-4 h-5/6 overflow-hidden flex flex-col">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="text-lg font-semibold">Sales History</h3>
                    <p class="text-sm text-gray-600" x-show="cashierName" x-text="'Cashier: ' + cashierName"></p>
                    <p class="text-sm text-gray-500">Only showing unsettled sales</p>
                </div>
                <button @click="closeSalesHistoryModal" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4 flex gap-4 items-center">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Date</label>
                    <input 
                        type="date" 
                        x-model="selectedHistoryDate"
                        @change="loadSalesHistory"
                        class="border border-gray-300 rounded-lg px-3 py-2"
                    >
                </div>
                
                <div class="flex gap-2">
                    <button 
                        @click="settleSale('all')"
                        x-show="salesHistory.length > 0"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm"
                    >
                        <i class="fas fa-check-circle mr-1"></i>Settle All
                    </button>
                    <button 
                        @click="refreshSalesHistory"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm"
                    >
                        <i class="fas fa-refresh mr-1"></i>Refresh
                    </button>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-4 gap-4 mb-4" x-show="salesSummary">
                <div class="bg-blue-50 p-3 rounded-lg">
                    <div class="text-sm text-blue-600">Total Sales</div>
                    <div class="text-lg font-semibold" x-text="formatCurrency(salesSummary?.total_sales || 0)"></div>
                </div>
                <div class="bg-green-50 p-3 rounded-lg">
                    <div class="text-sm text-green-600">Transactions</div>
                    <div class="text-lg font-semibold" x-text="salesSummary?.total_transactions || 0"></div>
                </div>
                <div class="bg-yellow-50 p-3 rounded-lg">
                    <div class="text-sm text-yellow-600">Cash Sales</div>
                    <div class="text-lg font-semibold" x-text="formatCurrency(salesSummary?.cash_sales || 0)"></div>
                </div>
                <div class="bg-purple-50 p-3 rounded-lg">
                    <div class="text-sm text-purple-600">Digital Sales</div>
                    <div class="text-lg font-semibold" x-text="formatCurrency(salesSummary?.digital_sales || 0)"></div>
                </div>
            </div>
            
            <!-- Sales List -->
            <div class="flex-1 overflow-y-auto bg-gray-50 rounded-lg">
                <table class="w-full text-sm">
                    <thead class="bg-gray-200 sticky top-0">
                        <tr>
                            <th class="px-3 py-3 text-left">
                                <input type="checkbox" @change="toggleSelectAll" x-model="selectAll" class="rounded">
                            </th>
                            <th class="px-3 py-3 text-left">Invoice</th>
                            <th class="px-3 py-3 text-left">Customer</th>
                            <th class="px-3 py-3 text-left">Items</th>
                            <th class="px-3 py-3 text-left">Subtotal</th>
                            <th class="px-3 py-3 text-left">Discount</th>
                            <th class="px-3 py-3 text-left">Total</th>
                            <th class="px-3 py-3 text-left">Payment</th>
                            <th class="px-3 py-3 text-left">Time</th>
                            <th class="px-3 py-3 text-left">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="sale in salesHistory" :key="sale.id">
                            <tr class="border-b hover:bg-gray-100">
                                <td class="px-3 py-3">
                                    <input type="checkbox" x-model="selectedSales" :value="sale.id" class="rounded">
                                </td>
                                <td class="px-3 py-3 font-medium" x-text="sale.invoice_number"></td>
                                <td class="px-3 py-3" x-text="sale.customer?.name || 'Walk-in'"></td>
                                <td class="px-3 py-3">
                                    <div class="text-xs">
                                        <template x-for="item in sale.sale_items" :key="item.id">
                                            <div x-text="item.product.name + ' (x' + item.quantity + ')'"></div>
                                        </template>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-sm" x-text="formatCurrency(sale.subtotal)"></td>
                                <td class="px-3 py-3">
                                    <div class="text-xs space-y-1">
                                        <div x-show="sale.customer_discount_amount > 0" class="text-green-600">
                                            <i class="fas fa-star mr-1"></i>
                                            <span x-text="formatCurrency(sale.customer_discount_amount)"></span>
                                            <span x-text="'(' + sale.customer_discount_percentage + '%)'"></span>
                                        </div>
                                        <div x-show="sale.manual_discount_amount > 0" class="text-blue-600">
                                            <i class="fas fa-percentage mr-1"></i>
                                            <span x-text="formatCurrency(sale.manual_discount_amount)"></span>
                                            <span x-text="'(' + sale.manual_discount_percentage + '%)'"></span>
                                        </div>
                                        <div x-show="sale.discount_amount > 0" class="font-medium text-yellow-600">
                                            Total: <span x-text="formatCurrency(sale.discount_amount)"></span>
                                        </div>
                                        <div x-show="sale.discount_amount == 0" class="text-gray-400">
                                            No discount
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 font-semibold" x-text="formatCurrency(sale.total_amount)"></td>
                                <td class="px-3 py-3">
                                    <span class="inline-block bg-gray-300 px-2 py-1 rounded-full text-xs" 
                                          x-text="sale.payments[0]?.payment_method || 'N/A'"></span>
                                </td>
                                <td class="px-3 py-3 text-xs" x-text="new Date(sale.sale_date).toLocaleTimeString()"></td>
                                <td class="px-3 py-3">
                                    <button 
                                        @click="settleSale(sale.id)"
                                        class="bg-green-500 hover:bg-green-600 text-white px-2 py-1 rounded text-xs"
                                    >
                                        <i class="fas fa-check"></i> Settle
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                
                <div x-show="salesHistory.length === 0" class="text-center py-12 text-gray-500">
                    <i class="fas fa-receipt text-4xl mb-4"></i>
                    <p>No unsettled sales found for selected date</p>
                </div>
            </div>
            
            <!-- Settlement Actions -->
            <div class="mt-4 flex justify-between items-center" x-show="selectedSales.length > 0">
                <span class="text-sm text-gray-600" x-text="'Selected: ' + selectedSales.length + ' sales'"></span>
                <button 
                    @click="settleSale('selected')"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"
                >
                    <i class="fas fa-check-circle mr-1"></i>Settle Selected
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function posApp() {
    return {
        // Data
        products: @json($products),
        customers: @json($customers),
        displayProducts: [],
        cartItems: [],
        selectedCustomer: '',
        searchQuery: '',
        
        // Discount
        customerDiscount: 0,
        
        // Payment
        showPaymentModal: false,
        showSuccessModal: false,
        paymentMethod: 'cash',
        cashAmount: 0,
        referenceNumber: '',
        saleNotes: '',
        processing: false,
        lastSale: null,
        
        // Customer
        showCustomerModal: false,
        customerProcessing: false,
        newCustomer: {
            name: '',
            phone: '',
            email: '',
            address: '',
            is_member: false
        },
        
        // Sales History
        showSalesHistoryModal: false,
        salesHistory: [],
        salesSummary: null,
        selectedHistoryDate: new Date().toISOString().split('T')[0],
        cashierName: '',
        selectedSales: [],
        selectAll: false,
        
        // Return/Refund
        showReturnModal: false,
        returnInvoiceNumber: '',
        returnSale: null,
        returnItems: [],
        returnReason: '',
        refundMethod: 'cash',
        
        // Initialize
        init() {
            this.displayProducts = this.products;
            this.calculateTotals();
            // Store global reference for navigation button
            window.posAppInstance = this;
        },
        
        // Computed properties
        get subtotal() {
            return this.cartItems.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
        },
        
        get customerDiscountAmount() {
            return this.subtotal * (this.customerDiscount / 100);
        },
        
        get totalDiscountAmount() {
            return this.customerDiscountAmount;
        },        get discountAmount() {
            return this.totalDiscountAmount;
        },
        
        get taxAmount() {
            return (this.subtotal - this.discountAmount) * 0.11; // 11% tax
        },
        
        get totalAmount() {
            return this.subtotal - this.discountAmount + this.taxAmount;
        },
        
        get changeAmount() {
            return this.paymentMethod === 'cash' ? Math.max(0, this.cashAmount - this.totalAmount) : 0;
        },
        
        get canProcessPayment() {
            if (this.paymentMethod === 'cash') {
                return this.cashAmount >= this.totalAmount;
            }
            return this.referenceNumber.length > 0;
        },
        
        get returnRefundAmount() {
            return this.returnItems.reduce((sum, item) => {
                return sum + (item.return_quantity * item.unit_price);
            }, 0);
        },
        
        // Methods
        async handleBarcodeInput(event) {
            const barcode = this.searchQuery.trim();
            
            if (barcode === '') {
                return;
            }
            
            // Try to find product by barcode
            try {
                const response = await fetch('/pos/scan-barcode', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ barcode: barcode })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Add product to cart
                    const product = {
                        id: result.product.id,
                        name: result.product.name,
                        sku: result.product.sku,
                        barcode: result.product.barcode,
                        retail_price: result.product.retail_price,
                        current_stock: result.product.current_stock,
                        image: result.product.image_url
                    };
                    
                    this.addToCart(product);
                    this.searchQuery = ''; // Clear search after adding
                } else {
                    alert('Product not found with barcode: ' + barcode);
                }
            } catch (error) {
                console.error('Barcode scan error:', error);
                alert('Error scanning barcode');
            }
        },
        
        focusSearchInput() {
            this.$refs.searchInput.focus();
        },
        
        searchProducts() {
            if (this.searchQuery.trim() === '') {
                this.displayProducts = this.products;
                return;
            }
            
            const query = this.searchQuery.toLowerCase();
            this.displayProducts = this.products.filter(product => 
                product.name.toLowerCase().includes(query) ||
                product.sku.toLowerCase().includes(query) ||
                (product.barcode && product.barcode.toLowerCase().includes(query))
            );
        },
        
        addToCart(product) {
            if (product.current_stock <= 0) {
                alert('Product is out of stock');
                return;
            }
            
            const existingIndex = this.cartItems.findIndex(item => item.id === product.id);
            
            if (existingIndex >= 0) {
                if (this.cartItems[existingIndex].quantity < product.current_stock) {
                    this.cartItems[existingIndex].quantity++;
                } else {
                    alert('Not enough stock available');
                }
            } else {
                this.cartItems.push({
                    id: product.id,
                    name: product.name,
                    unit_price: product.retail_price,
                    quantity: 1,
                    max_stock: product.current_stock
                });
            }
            
            this.calculateTotals();
        },
        
        updateCartItemQuantity(index, newQuantity) {
            if (newQuantity <= 0) {
                this.removeFromCart(index);
                return;
            }
            
            const item = this.cartItems[index];
            if (newQuantity <= item.max_stock) {
                this.cartItems[index].quantity = newQuantity;
                this.calculateTotals();
            } else {
                alert('Not enough stock available');
            }
        },
        
        removeFromCart(index) {
            this.cartItems.splice(index, 1);
            this.calculateTotals();
        },
        
        clearCart() {
            this.cartItems = [];
            this.calculateTotals();
        },
        
        calculateTotals() {
            // Totals are computed properties, this is just for triggering reactivity
        },
        
        // Discount Functions
        updateCustomerDiscount() {
            if (this.selectedCustomer) {
                const customer = this.customers.find(c => c.id == this.selectedCustomer);
                this.customerDiscount = customer && customer.is_member ? customer.member_discount : 0;
            } else {
                this.customerDiscount = 0;
            }
        },
        
        calculateChange() {
            // Change is a computed property
        },
        
        openPaymentModal() {
            if (this.cartItems.length === 0) {
                alert('Cart is empty');
                return;
            }
            this.showPaymentModal = true;
            this.cashAmount = this.totalAmount; // Default to exact amount
        },
        
        closePaymentModal() {
            this.showPaymentModal = false;
            this.paymentMethod = 'cash';
            this.cashAmount = 0;
            this.referenceNumber = '';
        },
        
        selectPaymentMethod(method) {
            this.paymentMethod = method;
            if (method === 'cash') {
                this.cashAmount = this.totalAmount;
            }
        },
        
        async processSale() {
            if (!this.canProcessPayment) return;
            
            this.processing = true;
            
            const saleData = {
                items: this.cartItems.map(item => ({
                    product_id: item.id,
                    quantity: item.quantity,
                    unit_price: item.unit_price,
                    discount_amount: 0,
                    total_price: item.unit_price * item.quantity
                })),
                customer_id: this.selectedCustomer || null,
                outlet_id: 1, // Default outlet
                subtotal: this.subtotal,
                discount_amount: this.discountAmount,
                customer_discount_amount: this.customerDiscountAmount,
                customer_discount_percentage: this.customerDiscount,
                tax_amount: this.taxAmount,
                total_amount: this.totalAmount,
                paid_amount: this.paymentMethod === 'cash' ? this.cashAmount : this.totalAmount,
                change_amount: this.changeAmount,
                notes: this.saleNotes || null,
                payments: [{
                    method: this.paymentMethod,
                    amount: this.paymentMethod === 'cash' ? this.cashAmount : this.totalAmount,
                    reference: this.referenceNumber || null
                }]
            };
            
            try {
                const response = await fetch('/pos/process-sale', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(saleData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    this.lastSale = result.sale;
                    this.closePaymentModal();
                    this.showSuccessModal = true;
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error processing sale: ' + error.message);
            }
            
            this.processing = false;
        },
        
        printReceipt() {
            if (this.lastSale) {
                window.open(`/pos/receipt/${this.lastSale.id}`, '_blank');
            }
        },
        
        newSale() {
            this.clearCart();
            this.selectedCustomer = '';
            this.customerDiscount = 0;
            this.saleNotes = '';
            this.referenceNumber = '';
            this.showSuccessModal = false;
            this.lastSale = null;
        },
        
        toggleBarcodeScanner() {
            // Implement barcode scanner functionality
            alert('Barcode scanner not implemented yet');
        },
        
        formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        },
        
        // Customer functions
        openCustomerModal() {
            this.showCustomerModal = true;
            this.resetCustomerForm();
        },
        
        closeCustomerModal() {
            this.showCustomerModal = false;
            this.resetCustomerForm();
        },
        
        resetCustomerForm() {
            this.newCustomer = {
                name: '',
                phone: '',
                email: '',
                address: '',
                is_member: false
            };
        },
        
        async saveCustomer() {
            this.customerProcessing = true;
            
            try {
                const response = await fetch('/pos/add-customer', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(this.newCustomer)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Add new customer to the list
                    this.customers.push(result.customer);
                    // Select the new customer
                    this.selectedCustomer = result.customer.id;
                    // Close modal
                    this.closeCustomerModal();
                    
                    alert('Customer added successfully!');
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error adding customer: ' + error.message);
            }
            
            this.customerProcessing = false;
        },
        
        // Return/Refund functions
        openReturnModal() {
            this.showReturnModal = true;
            this.returnInvoiceNumber = '';
            this.returnSale = null;
            this.returnItems = [];
            this.returnReason = '';
            this.refundMethod = 'cash';
        },
        
        closeReturnModal() {
            this.showReturnModal = false;
            this.returnInvoiceNumber = '';
            this.returnSale = null;
            this.returnItems = [];
            this.returnReason = '';
            this.refundMethod = 'cash';
        },
        
        async searchInvoice() {
            if (!this.returnInvoiceNumber.trim()) {
                alert('Please enter invoice number');
                return;
            }
            
            try {
                const response = await fetch(`/pos/search-invoice?invoice=${this.returnInvoiceNumber}`);
                const result = await response.json();
                
                if (result.success) {
                    this.returnSale = result.sale;
                    this.returnItems = result.sale.sale_items.map(item => ({
                        product_id: item.product_id,
                        product_name: item.product.name,
                        original_quantity: item.quantity,
                        return_quantity: 0,
                        unit_price: item.unit_price,
                        condition: 'good'
                    }));
                } else {
                    alert('Invoice not found');
                }
            } catch (error) {
                alert('Error searching invoice: ' + error.message);
            }
        },
        
        async processReturn() {
            const itemsToReturn = this.returnItems.filter(item => item.return_quantity > 0);
            
            if (itemsToReturn.length === 0) {
                alert('Please select at least one item to return');
                return;
            }
            
            if (!this.returnReason.trim()) {
                alert('Please enter return reason');
                return;
            }
            
            try {
                const response = await fetch('/pos/process-return', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        sale_id: this.returnSale.id,
                        items: itemsToReturn,
                        reason: this.returnReason,
                        refund_method: this.refundMethod,
                        refund_amount: this.returnRefundAmount
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Return processed successfully! Return Number: ' + result.return.return_number);
                    this.closeReturnModal();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error processing return: ' + error.message);
            }
        },
        
        // Sales History functions
        openSalesHistoryModal() {
            this.showSalesHistoryModal = true;
            this.loadSalesHistory();
        },
        
        closeSalesHistoryModal() {
            this.showSalesHistoryModal = false;
            this.salesHistory = [];
            this.salesSummary = null;
            this.selectedSales = [];
            this.selectAll = false;
        },
        
        async loadSalesHistory() {
            try {
                const response = await fetch(`/pos/sales-history?date=${this.selectedHistoryDate}`);
                const result = await response.json();
                
                if (result.success) {
                    this.salesHistory = result.sales;
                    this.salesSummary = result.summary;
                    this.cashierName = result.cashier;
                } else {
                    alert('Error loading sales history: ' + result.message);
                }
            } catch (error) {
                alert('Error loading sales history: ' + error.message);
            }
        },
        
        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedSales = this.salesHistory.map(sale => sale.id);
            } else {
                this.selectedSales = [];
            }
        },
        
        refreshSalesHistory() {
            this.loadSalesHistory();
        },
        
        async settleSale(saleId) {
            if (!confirm('Are you sure you want to settle this sale?')) {
                return;
            }
            
            try {
                let url = '/pos/settle-sale';
                let salesIds = [];
                
                if (saleId === 'all') {
                    salesIds = this.salesHistory.map(sale => sale.id);
                } else if (saleId === 'selected') {
                    salesIds = this.selectedSales;
                } else {
                    salesIds = [saleId];
                }
                
                if (salesIds.length === 0) {
                    alert('No sales selected');
                    return;
                }
                
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        sale_ids: salesIds,
                        notes: 'Settled by cashier from POS'
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Sales settled successfully!');
                    this.loadSalesHistory(); // Refresh the list
                } else {
                    alert('Error settling sales: ' + result.message);
                }
            } catch (error) {
                alert('Error settling sales: ' + error.message);
            }
        }
    }
}

// Global function for navigation button
function openSalesHistory() {
    if (window.posAppInstance) {
        window.posAppInstance.openSalesHistoryModal();
    }
}
</script>
@endsection