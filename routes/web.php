<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MovementController;
use Illuminate\Support\Facades\Route;

// Rutas de Autenticación
Route::get('/', function () { return redirect()->route('login'); });
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'webLogin']);
Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('webLogout');

// Módulos Protegidos por Sesión Web
Route::middleware(['auth:web'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ==========================================
    // MÓDULO DE PRODUCTOS
    // ==========================================
    Route::get('/products', [ProductController::class, 'webIndex'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'webCreate'])->name('products.create');
    Route::post('/products', [ProductController::class, 'webStore'])->name('products.store');

    // ==========================================
    // MÓDULO DE LOTES
    // ==========================================
    Route::get('/allotments', function() {
        try {
            $user = auth()->user();
            $allotments = \App\Models\Allotment::whereHas('warehouse.branches', function($q) use ($user) {
                                    $q->where('company_id', $user->company_id);
                                })
                                ->with(['movement', 'allotmentDetails', 'allotmentDetails.product', 'allotmentDetails.product.warehouses'])
                                ->get()
                                ->map(function($allotment) {
                                    $detail = $allotment->allotmentDetails->first();
                                    $totalStock = 0;
                                    if ($detail && $detail->product) {
                                        $warehouseProduct = $detail->product->warehouses->where('id', $allotment->warehouse_id)->first();
                                        if ($warehouseProduct) {
                                            $totalStock = $warehouseProduct->pivot->stock_available;
                                        }
                                    }
                                    return (object)[
                                        'id' => $allotment->id,
                                        'code' => $allotment->code,
                                        'expiration_date' => $allotment->expiration_date,
                                        'warehouse_id' => $allotment->warehouse_id,
                                        'fecha_ingreso' => $allotment->movement ? $allotment->movement->created_at : null,
                                        'serie' => $allotment->movement ? $allotment->movement->serie : null,
                                        'correlativo' => $allotment->movement ? $allotment->movement->number : null,
                                        'product_name' => $detail ? $detail->product->name : null,
                                        'barcode' => $detail ? $detail->product->barcode : null,
                                        'stock_actual' => $detail ? $detail->quantity : 0,
                                        'despachado' => $detail ? $detail->quantity_dispatch : 0,
                                        'available' => $detail ? ($detail->quantity - $detail->quantity_dispatch) : 0,
                                        'total_stock' => $totalStock
                                    ];
                                });
        } catch (\Exception $e) {
            $allotments = [];
        }
        return view('allotments.index', compact('allotments'));
    })->name('allotments.index');


    // ==========================================
    // MÓDULO DE MOVIMIENTOS
    // ==========================================
    Route::get('/movements', function() {
        try {
            $user = auth()->user();
            $movementIds = \Illuminate\Support\Facades\DB::table('movement_details')
                ->join('movements', 'movement_details.movement_id', '=', 'movements.id')
                ->join('products', 'movement_details.product_id', '=', 'products.id')
                ->where('products.company_id', $user->company_id)
                ->pluck('movements.id')
                ->unique();
                
            $movements = [];
            foreach ($movementIds as $movementId) {
                $movementData = \Illuminate\Support\Facades\DB::table('movements')
                    ->where('movements.id', $movementId)
                    ->select(
                        'movements.created_at',
                        'movements.movement_type_id',
                        'movements.serie',
                        'movements.number'
                    )
                    ->first();
                
                $details = \Illuminate\Support\Facades\DB::table('movement_details')
                    ->join('products', 'movement_details.product_id', '=', 'products.id')
                    ->where('movement_details.movement_id', $movementId)
                    ->select(
                        'products.name as product_name',
                        \Illuminate\Support\Facades\DB::raw('(movement_details.quantity_in + movement_details.quantity_out) as quantity')
                    )
                    ->get();
                
                $allotmentCodes = \Illuminate\Support\Facades\DB::table('allotments')
                    ->where('allotments.movement_id', $movementId)
                    ->pluck('code')
                    ->toArray();
                
                // Also add allotments used in outgoing movements (from allotment_details)
                $outgoingAllotments = \Illuminate\Support\Facades\DB::table('allotment_details')
                    ->join('allotments', 'allotment_details.allotment_id', '=', 'allotments.id')
                    ->whereIn('allotments.id', function($query) use ($movementId) {
                        $query->select('allotment_id')
                            ->from('allotment_details')
                            ->where('allotment_details.quantity_dispatch', '>', 0);
                    })
                    ->pluck('allotments.code')
                    ->toArray();
                
                $allotmentCodes = array_unique(array_merge($allotmentCodes, $outgoingAllotments));
                
                foreach ($details as $detail) {
                    $movements[] = (object)[
                        'created_at' => $movementData->created_at,
                        'movement_type_id' => $movementData->movement_type_id,
                        'serie' => $movementData->serie,
                        'number' => $movementData->number,
                        'product_name' => $detail->product_name,
                        'quantity' => $detail->quantity,
                        'allotment_codes' => $allotmentCodes
                    ];
                }
            }
        } catch (\Exception $e) {
            $movements = [];
        }
        return view('movements.index', compact('movements'));
    })->name('movements.index');

    Route::get('/movements/create', function() {
        $user = auth()->user();

        // Get all allotments with their details
        $allotments = \App\Models\Allotment::whereHas('warehouse.branches', function($q) use ($user) {
                                $q->where('company_id', $user->company_id);
                            })
                            ->with(['allotmentDetails'])
                            ->get()
                            ->map(function($allotment) {
                                $detail = $allotment->allotmentDetails->first();
                                return [
                                    'id' => $allotment->id,
                                    'code' => $allotment->code,
                                    'expiration_date' => $allotment->expiration_date,
                                    'warehouse_id' => $allotment->warehouse_id,
                                    'quantity' => $detail ? $detail->quantity : 0,
                                    'quantity_dispatch' => $detail ? $detail->quantity_dispatch : 0,
                                    'available' => $detail ? ($detail->quantity - $detail->quantity_dispatch) : 0
                                ];
                            });

        // Get lot product mappings
        $loteProductos = \Illuminate\Support\Facades\DB::table('allotment_details')
            ->join('products', 'allotment_details.product_id', '=', 'products.id')
            ->where('products.company_id', $user->company_id)
            ->select('allotment_details.allotment_id', 'products.id as product_id', 'products.name as product_name')
            ->get();

        $branches = \App\Models\Branch::where('company_id', $user->company_id)->get();
        $warehouseId = \App\Models\Warehouse::whereHas('branches', function($q) use ($user) {
                            $q->where('company_id', $user->company_id);
                        })->value('id') ?? 1;

        $products = \App\Models\Product::where('company_id', $user->company_id)->where('is_inventoriable', true)->get();
        $movementTypes = \App\Models\MovementType::all();

        return view('movements.create', compact('allotments', 'loteProductos', 'branches', 'warehouseId', 'products', 'movementTypes'));
    })->name('movements.create');

    Route::post('/movements', function(\Illuminate\Http\Request $request) {
        return redirect()->route('movements.index')->with('error', 'Por favor usa el formulario de múltiples productos!');
    })->name('movements.store');
});
