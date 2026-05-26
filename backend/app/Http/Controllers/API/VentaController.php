<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VentaController extends Controller
{
    /**
     * Display a listing of sales.
     */
    public function index()
    {
        $ventas = Venta::with('producto')->orderBy('created_at', 'desc')->get();
        return response()->json($ventas, 200);
    }

    /**
     * Store a newly created sale in storage.
     */
    public function store(Request $request)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1',
        ], [
            'producto_id.required' => 'El producto es requerido.',
            'producto_id.exists' => 'El producto seleccionado no existe.',
            'cantidad.required' => 'La cantidad es requerida.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // 2. Process sale inside transaction for data integrity
        return DB::transaction(function () use ($request) {
            $producto = Producto::lockForUpdate()->find($request->producto_id);

            // Validate stock
            if ($producto->stock < $request->cantidad) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock insuficiente.',
                    'errors' => [
                        'cantidad' => ["Stock insuficiente. Stock disponible: {$producto->stock}."]
                    ]
                ], 422);
            }

            // Calculate total
            $total = $producto->precio * $request->cantidad;

            // Descontar stock
            $producto->stock -= $request->cantidad;
            $producto->save();

            // Guardar venta
            $venta = Venta::create([
                'producto_id' => $request->producto_id,
                'cantidad' => $request->cantidad,
                'total' => $total,
            ]);

            // Load relation for response
            $venta->load('producto');

            return response()->json([
                'success' => true,
                'message' => 'Venta registrada con éxito.',
                'venta' => $venta,
                'producto' => $producto
            ], 201);
        });
    }
}
