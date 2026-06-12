@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="m-0 text-secondary fw-bold"><i class="fas fa-exchange-alt me-2 text-info"></i>Kardex / Movimientos de Almacén</h3>
        <a href="{{ route('movements.create') }}" class="btn btn-primary shadow-sm">Registrar Entrada / Salida</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 shadow-sm"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary">
                    <tr>
                        <th>Fecha Registro</th>
                        <th>Serie</th>
                        <th>Correlativo</th>
                        <th>Producto / Medicamento</th>
                        <th>Tipo Operación</th>
                        <th>Cantidad Afectada</th>
                        <th>Lote Involucrado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $mov)
                    <tr>
                        <td>{{ isset($mov->created_at) ? \Carbon\Carbon::parse($mov->created_at)->format('d/m/Y H:i') : 'Reciente' }}</td>

                        <td class="fw-bold text-primary">{{ $mov->serie ?? '-' }}</td>
                        
                        <td class="fw-bold text-primary">{{ $mov->number ?? '-' }}</td>

                        <td class="fw-bold text-dark">{{ $mov->product_name ?? 'Producto General' }}</td>

                        <td>
                            @if(($mov->movement_type_id ?? 1) == 1)
                                <span class="badge bg-success"><i class="fas fa-arrow-down me-1"></i> Entrada / Ingreso</span>
                            @elseif(($mov->movement_type_id ?? 1) == 2)
                                <span class="badge bg-danger"><i class="fas fa-arrow-up me-1"></i> Salida / Mercadería</span>
                            @else
                                <span class="badge bg-primary"><i class="fas fa-shopping-cart me-1"></i> Venta Registrada</span>
                            @endif
                        </td>

                        <td class="fw-bold fs-6 text-secondary">{{ $mov->quantity ?? 0 }} unidades</td>

                        <td>
                            @if(isset($mov->allotment_codes) && count($mov->allotment_codes) > 0)
                                @foreach($mov->allotment_codes as $code)
                                    <span class="text-primary fw-mono fw-bold d-block">
                                        <i class="fas fa-hashtag me-1 text-muted"></i>{{ $code }}
                                    </span>
                                @endforeach
                            @else
                                <span class="text-muted fw-mono">Inventario General / Sin Lote</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-exchange-alt d-block fa-2x mb-2 opacity-50"></i>
                            Aún no se registran movimientos en el historial.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
