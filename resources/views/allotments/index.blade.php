@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="m-0 text-secondary fw-bold"><i class="fas fa-boxes me-2 text-primary"></i>Control de Lotes</h3>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 shadow-sm"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                    <tr>
                        <th>F. Ingreso</th>
                        <th>Doc. Serie-Corr.</th>
                        <th>Cód. Lote</th>
                        <th>Producto</th>
                        <th>Cód. Barras</th>
                        <th>F. Vencimiento</th>
                        <th>Días Restantes</th>
                        <th>Stock Act.</th>
                        <th>Despachado</th>
                        <th>Stock Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allotments as $lote)
                    @php
                        $dias = null;
                        if(!empty($lote->expiration_date)) {
                            // Convertimos las fechas de forma estricta para forzar un número ENTERO
                            $fechaVenc = \Carbon\Carbon::parse($lote->expiration_date)->startOfDay();
                            $fechaHoy = \Carbon\Carbon::now()->startOfDay();
                            $dias = (int) $fechaHoy->diffInDays($fechaVenc, false);
                        }
                    @endphp
                    <tr>
                        <td>{{ $lote->fecha_ingreso ? \Carbon\Carbon::parse($lote->fecha_ingreso)->format('d/m/Y') : 'F. Inicial' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $lote->serie ?? 'LOTE' }}-{{ $lote->correlativo ?? '0000' }}</span></td>
                        <td class="fw-bold text-primary">{{ $lote->code }}</td>

                        <td class="fw-bold text-dark">
                            @if(!empty($lote->product_name))
                                {{ $lote->product_name }}
                            @else
                                <span class="text-muted fw-normal"><i class="fas fa-spinner fa-spin me-1 text-warning"></i> Esperando producto...</span>
                            @endif
                        </td>

                        <td class="text-muted">{{ $lote->barcode ?? 'S/B' }}</td>
                        <td>{{ $lote->expiration_date ? \Carbon\Carbon::parse($lote->expiration_date)->format('d/m/Y') : 'No perecible' }}</td>

                        <td>
                            @if(is_null($dias))
                                <span class="badge bg-secondary">Inmortal</span>
                            @else
                                <span class="fw-bold {{ $dias <= 30 ? 'text-danger' : 'text-success' }}">
                                    {{ $dias }} {{ $dias == 1 ? 'día' : 'días' }}
                                </span>
                            @endif
                        </td>
                        <td><span class="badge bg-info text-white">{{ $lote->stock_actual ?? 0 }} u.</span></td>
                        <td><span class="text-muted">{{ $lote->despachado ?? 0 }} u.</span></td>
                        <td><span class="badge bg-success text-white">{{ $lote->total_stock ?? 0 }} u.</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">No hay lotes registrados.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
