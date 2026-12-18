<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Boleta Preimpresa #{{ $folio }}</title>
    <style>
        @page {
            /* Tamaño exacto de la boleta física: 10.30 cm ancho x 17.30 cm alto */
            size: 10.30cm 17.30cm;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            width: 10.30cm;
            height: 17.30cm;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            font-weight: bold;
            color: #000000;
            position: relative;
        }
        .campo {
            position: absolute;
            white-space: nowrap;
            overflow: hidden;
            line-height: 1;
        }
        .texto-chico {
            font-size: 7.5pt;
        }
        .centrado {
            text-align: center;
        }
        .derecha {
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $fechaObj = \Carbon\Carbon::parse($venta->fecha_venta ?? now());
        $mesesEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];
        $diaVenta   = $fechaObj->format('d');
        $mesVenta   = $mesesEs[(int) $fechaObj->format('n')];
        $anioCorto  = $fechaObj->format('y'); // Ej: "26" para completar "de 2__26__"

        // Fecha límite de pago (último pago estimado según plazo y frecuencia)
        $numPagos   = max(1, (int) ($venta->num_pagos ?? 1));
        $frecDias   = max(1, (int) ($venta->frecuencia_dias ?? 7));
        $fechaPrimer = !empty($venta->fecha_proximo_pago)
            ? \Carbon\Carbon::parse($venta->fecha_proximo_pago)
            : $fechaObj->copy()->addDays($frecDias);
        $fechaLimite = $fechaPrimer->copy()->addDays(($numPagos - 1) * $frecDias)->format('d/m/Y');

        $garantiaTexto = ($venta->tipo_venta === 'Contado')
            ? '30 días'
            : ($numPagos . ' ' . ($venta->frecuencia_nombre ?? 'pagos'));

        $montoTotalPagare = (float) ($detalle->subtotal ?? $venta->total ?? 0);
        $montoAbonoPagare = (float) ($venta->pago_cuota ?? 0);
        $frecuenciaStr    = strtolower($venta->frecuencia_nombre ?? 'semanales');
    @endphp

    {{-- 1. CUENTA NÚM. (4.30 cm desde el borde superior) --}}
    <div class="campo centrado" style="top: 4.02cm; left: 7.15cm; width: 2.50cm; font-size: 9.5pt;">
        {{ $folio }}
    </div>

    {{-- 2. FECHA: a [dia] de [mes] de 2[año] --}}
    <div class="campo centrado" style="top: 4.62cm; left: 3.72cm; width: 0.85cm;">
        {{ $diaVenta }}
    </div>
    <div class="campo centrado" style="top: 4.62cm; left: 5.05cm; width: 2.30cm;">
        {{ $mesVenta }}
    </div>
    <div class="campo" style="top: 4.62cm; left: 7.92cm; width: 1.50cm;">
        {{ $anioCorto }}
    </div>

    {{-- 3. LÍNEAS DE DATOS DEL CLIENTE Y VENTA --}}
    {{-- Sr. --}}
    <div class="campo" style="top: 5.18cm; left: 1.95cm; width: 7.70cm;">
        {{ mb_strtoupper($cliente->nombre ?? 'CLIENTE GENERAL') }}
    </div>

    {{-- Calle --}}
    <div class="campo" style="top: 5.68cm; left: 2.25cm; width: 7.40cm;">
        {{ mb_strtoupper($cliente->calle ?? '') }}
    </div>

    {{-- Colonia --}}
    <div class="campo" style="top: 6.18cm; left: 2.65cm; width: 7.00cm;">
        {{ mb_strtoupper($cliente->colonia ?? '') }}
    </div>

    {{-- Pueblo ó Lugar --}}
    <div class="campo" style="top: 6.68cm; left: 3.75cm; width: 5.90cm;">
        {{ mb_strtoupper($cliente->ciudad ?? '') }}
    </div>

    {{-- Vendedor --}}
    <div class="campo" style="top: 7.18cm; left: 2.95cm; width: 6.70cm;">
        {{ mb_strtoupper($vendedor->username ?? '') }}
    </div>

    {{-- Tiempo de Garantía --}}
    <div class="campo" style="top: 7.68cm; left: 4.45cm; width: 5.20cm;">
        {{ mb_strtoupper($garantiaTexto) }}
    </div>

    {{-- Fecha Límite de Pago --}}
    <div class="campo" style="top: 8.18cm; left: 4.65cm; width: 5.00cm;">
        {{ $venta->tipo_venta === 'Contado' ? 'CONTADO' : $fechaLimite }}
    </div>

    {{-- Número de Serie --}}
    <div class="campo" style="top: 8.68cm; left: 3.85cm; width: 5.80cm;">
        {{ mb_strtoupper($detalle->numero_serie ?? 'S/N') }}
    </div>

    {{-- 4. TABLA DE MERCANCÍA (Fila 1 del recuadro impreso) --}}
    <div class="campo centrado" style="top: 9.78cm; left: 1.40cm; width: 1.15cm;">
        {{ $detalle->cantidad ?? 1 }}
    </div>
    <div class="campo texto-chico" style="top: 9.80cm; left: 2.70cm; width: 4.35cm;">
        {{ mb_strtoupper($detalle->nombre_articulo ?? '') }}
    </div>
    <div class="campo derecha" style="top: 9.78cm; left: 7.15cm; width: 2.35cm;">
        ${{ number_format($montoTotalPagare, 2) }}
    </div>

    {{-- 5. PAGARÉ INFERIOR --}}
    {{-- "...la cantidad de $________" --}}
    <div class="campo centrado" style="top: 12.12cm; left: 5.15cm; width: 4.45cm;">
        ${{ number_format($montoTotalPagare, 2) }}
    </div>

    {{-- "...en abonos de $________" --}}
    <div class="campo centrado" style="top: 13.02cm; left: 7.20cm; width: 2.45cm; font-size: 8pt;">
        @if($venta->tipo_venta === 'Contado')
            CONTADO
        @else
            ${{ number_format($montoAbonoPagare, 2) }}
        @endif
    </div>

    {{-- "...[frecuencia] a partir de esta fecha..." (línea debajo de "en abonos de") --}}
    @if($venta->tipo_venta !== 'Contado')
        <div class="campo centrado texto-chico" style="top: 13.48cm; left: 1.45cm; width: 2.65cm;">
            {{ mb_strtoupper($frecuenciaStr) }}
        </div>
    @endif
</body>
</html>