<?php
declare(strict_types=1);

/**
 * Constantes del emisor (ArtDesign) para comprobantes tributarios de El Salvador.
 * Ajuste NIT, NRC y demás datos reales antes de emitir documentos oficiales.
 */
const EMISOR_RAZON_SOCIAL = 'ArtDesign';
const EMISOR_NIT = '0614-000000-000-0';
const EMISOR_NRC = '000000-0';
const EMISOR_GIRO = 'Servicios de diseno e impresion';
const EMISOR_DIRECCION = 'Santa Ana, El Salvador';
const EMISOR_TELEFONO = '';
const EMISOR_CORREO = '';

/** Tasa de IVA vigente en El Salvador (13%). */
const TASA_IVA_SV = 0.13;

/**
 * Desglosa un monto que YA incluye IVA segun normativa salvadorena.
 * Subtotal = Total / 1.13 ; IVA = Total - Subtotal
 *
 * @return array{subtotal: float, iva: float, total: float}
 */
function desglosarIvaElSalvador(float $totalConIva): array
{
    $total = round($totalConIva, 2);
    $subtotal = round($total / (1 + TASA_IVA_SV), 2);
    $iva = round($total - $subtotal, 2);

    return [
        'subtotal' => $subtotal,
        'iva' => $iva,
        'total' => $total,
    ];
}

/**
 * Etiqueta legible del tipo de comprobante almacenado en pedidos.tipo_comprobante.
 */
function etiquetaTipoComprobante(string $tipo): string
{
    return match ($tipo) {
        'ticket' => 'Ticket',
        'fcf' => 'Factura Consumidor Final',
        'ccf' => 'Comprobante Credito Fiscal',
        default => 'Ticket',
    };
}

/**
 * Formato monetario estandar para comprobantes ($ 1,234.56).
 */
function formatCurrencySV(float $amount): string
{
    return '$ ' . number_format($amount, 2, '.', ',');
}
