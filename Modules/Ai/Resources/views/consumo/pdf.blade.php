<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Consumo de IA</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 8px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 4px 5px; text-align: left; }
        th { background: #f3f4f6; font-size: 8px; text-transform: uppercase; color: #374151; }
        .num { text-align: right; }
        .totales { margin: 0 0 10px; }
        .totales td { border: 0; padding: 2px 10px 2px 0; font-size: 9px; }
        .totales strong { font-size: 11px; }
        .error { color: #b91c1c; }
    </style>
</head>
<body>
    <h1>Consumo de IA</h1>
    <p>
        Generado el {{ $generado }}
        @if (! empty($filtros['desde']) || ! empty($filtros['hasta']))
            · Periodo: {{ $filtros['desde'] ?: 'inicio' }} a {{ $filtros['hasta'] ?: 'hoy' }}
        @endif
        @if (! empty($filtros['provider']))
            · Proveedor: {{ $filtros['provider'] }}
        @endif
        @if (! empty($filtros['module']))
            · Módulo: {{ $filtros['module'] }}
        @endif
        @if (! empty($filtros['model']))
            · Modelo: {{ $filtros['model'] }}
        @endif
        @if (! empty($filtros['agent']))
            · Agente: {{ $filtros['agent'] }}
        @endif
    </p>

    <table class="totales">
        <tr>
            <td>Consultas: <strong>{{ number_format($totales['requests'], 0, ',', '.') }}</strong></td>
            <td>Tokens: <strong>{{ number_format($totales['tokens'], 0, ',', '.') }}</strong></td>
            @if ($canSeeCost)
                <td>Costo real: <strong>US$ {{ number_format($totales['cost'], 10, '.', ',') }}</strong></td>
            @endif
            @if ($canSeeSale)
                <td>Precio usuario: <strong>US$ {{ number_format($totales['sale_cost'], 10, '.', ',') }}</strong></td>
            @endif
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Módulo</th>
                <th>Proveedor / modelo</th>
                <th>Agente</th>
                <th>Pantalla</th>
                <th class="num">Entrada</th>
                <th class="num">Salida</th>
                <th class="num">Total</th>
                @if ($canSeeCost)
                    <th class="num">Costo real USD</th>
                @endif
                @if ($canSeeSale)
                    <th class="num">Precio usuario USD</th>
                @endif
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>
                    <td>{{ $fila['fecha'] }}</td>
                    <td>{{ $fila['usuario'] }}</td>
                    <td>{{ $fila['modulo'] ?: '—' }}</td>
                    <td>{{ $fila['proveedor'] }} / {{ $fila['modelo'] }}</td>
                    <td>{{ $fila['agente'] ?: '—' }}</td>
                    <td>{{ $fila['pantalla'] ?: '—' }}</td>
                    <td class="num">{{ number_format($fila['prompt_tokens'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($fila['completion_tokens'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($fila['total_tokens'], 0, ',', '.') }}</td>
                    @if ($canSeeCost)
                        <td class="num">{{ number_format($fila['costo'], 10, '.', ',') }}</td>
                    @endif
                    @if ($canSeeSale)
                        <td class="num">
                            {{ $fila['precio_venta'] !== null ? number_format($fila['precio_venta'], 10, '.', ',') : '—' }}
                        </td>
                    @endif
                    <td class="{{ $fila['estado'] === 'error' ? 'error' : '' }}">
                        {{ $fila['estado'] === 'error' ? 'Error' : 'Correcta' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 10 + ($canSeeCost ? 1 : 0) + ($canSeeSale ? 1 : 0) }}">No hay consultas con esos filtros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
