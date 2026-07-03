<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #2b2118; font-size: 12px; }
        h1 { color: #7b3f00; margin-bottom: 0; }
        h2 { color: #7b3f00; border-bottom: 1px solid #e4d8c8; padding-bottom: 3px; margin-top: 20px; font-size: 14px; }
        .sub { color: #6b5d4d; font-size: 11px; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #e4d8c8; padding: 5px 7px; text-align: left; }
        th { background: #f3ece2; }
        td.num, th.num { text-align: right; }
        .kpi { display: inline-block; margin-right: 18px; }
        .kpi b { font-size: 16px; color: #7b3f00; }
    </style>
</head>
<body>
    <h1>Tu Café - Cotoca</h1>
    <div class="sub">Reporte gerencial · generado el {{ $generado }}</div>

    <h2>Cuentas por cobrar</h2>
    <p>
        <span class="kpi">Ventas pendientes: <b>{{ $datos['cuentas_por_cobrar']['cantidad'] }}</b></span>
        <span class="kpi">Monto: <b>Bs {{ number_format($datos['cuentas_por_cobrar']['monto'], 2) }}</b></span>
    </p>

    <h2>Ventas (últimos {{ $datos['dias'] }} días)</h2>
    <table>
        <thead><tr><th>Día</th><th class="num">Ventas</th><th class="num">Monto (Bs)</th></tr></thead>
        <tbody>
            @forelse ($datos['ventas_por_dia'] as $v)
                <tr><td>{{ $v['dia'] }}</td><td class="num">{{ $v['cantidad'] }}</td><td class="num">{{ number_format($v['monto'], 2) }}</td></tr>
            @empty
                <tr><td colspan="3">Sin ventas en el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Productos más vendidos (últimos {{ $datos['dias'] }} días)</h2>
    <table>
        <thead><tr><th>Producto</th><th class="num">Unidades</th><th class="num">Ingreso (Bs)</th></tr></thead>
        <tbody>
            @forelse ($datos['productos_top'] as $p)
                <tr><td>{{ $p['nombre'] }}</td><td class="num">{{ $p['unidades'] }}</td><td class="num">{{ number_format($p['ingreso'], 2) }}</td></tr>
            @empty
                <tr><td colspan="3">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Uso de mesas</h2>
    <table>
        <thead><tr><th>Estado</th><th class="num">Mesas</th></tr></thead>
        <tbody>
            @foreach ($datos['uso_mesas'] as $estado => $cant)
                <tr><td>{{ ucfirst($estado) }}</td><td class="num">{{ $cant }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Delivery</h2>
    <table>
        <thead><tr><th>Estado</th><th class="num">Envíos</th></tr></thead>
        <tbody>
            @forelse ($datos['delivery']['por_estado'] as $estado => $cant)
                <tr><td>{{ ucfirst(str_replace('_', ' ', $estado)) }}</td><td class="num">{{ $cant }}</td></tr>
            @empty
                <tr><td colspan="2">Sin envíos.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Estadísticas de acceso (bitácora)</h2>
    <p>
        @foreach ($datos['acceso']['logins'] as $accion => $cant)
            <span class="kpi">{{ ucfirst(str_replace('_', ' ', $accion)) }}: <b>{{ $cant }}</b></span>
        @endforeach
    </p>
    <table>
        <thead><tr><th>Recurso más accedido</th><th class="num">Accesos</th></tr></thead>
        <tbody>
            @forelse ($datos['acceso']['recursos_mas_accedidos'] as $r)
                <tr><td>{{ $r['recurso'] }}</td><td class="num">{{ $r['cantidad'] }}</td></tr>
            @empty
                <tr><td colspan="2">Sin registros.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
