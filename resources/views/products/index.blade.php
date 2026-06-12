@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="m-0 text-secondary fw-bold"><i class="fas fa-boxes me-2 text-info"></i>Catálogo de Almacén</h3>
        <a href="{{ route('products.create') }}" class="btn btn-primary shadow-sm">
            <i class="fas fa-plus me-1"></i> Nuevo Producto
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success shadow-sm py-2">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary">
                    <tr>
                        <th>Código Único</th>
                        <th>Nombre del Producto / Medicamento</th>
                        <th>Precio Venta</th>
                        <th>Costo</th>
                        <th>Código Barras</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr>
                        <td class="text-muted small fw-bold">{{ $product->code ?? 'S/C' }}</td>

                        <td class="fw-bold text-dark">{{ $product->name }}</td>

                        <td>S/. {{ number_format($product->price ?? 0, 2) }}</td>

                        <td>S/. {{ number_format($product->price_cost ?? 0, 2) }}</td>

                        <td class="text-muted small">{{ $product->barcode ?? 'S/B' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="fas fa-box-open d-block fa-2x mb-2 opacity-50"></i>
                            No hay productos registrados aún en esta compañía.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
