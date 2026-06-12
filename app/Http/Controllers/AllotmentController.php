<?php

namespace App\Http\Controllers;

use App\Models\Allotment;
use Illuminate\Http\Request;

class AllotmentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Allotment::with(['allotmentDetails', 'movement', 'allotmentDetails.product', 'warehouse']);

        if ($request->has('product_id')) {
            $query->whereHas('allotmentDetails', function ($q) use ($request) {
                $q->where('product_id', $request->product_id);
            });
        }
        if ($request->has('movement_id')){
            $query->where('movement_id', $request->movement_id);
        }

        if ($request->has('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
         $query->whereHas('movement', function ($q) use ($user) {
                $qb->where('movement', $request->movement_id);
        

        $query->whereHas('warehouse', function ($q) use ($user) {
            $q->whereHas('branches', function ($qb) use ($user) {
                $qb->where('company_id', $user->company_id);
            });
        });

        $allotments = $query->get();

        return response()->json($allotments);
    }
    }
}