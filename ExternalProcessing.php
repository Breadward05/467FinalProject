<?php

require_once __DIR__ . '/QuoteCalculations.php';

/**
 * Local stand-in for the external purchase-order processing system.
 * Replace this function with the real integration if the instructor provides one.
 */
function processPurchaseOrderExternally(array $purchaseOrder): array
{
    if (empty($purchaseOrder['quote_id']) || empty($purchaseOrder['final_amount'])) {
        throw new InvalidArgumentException('Purchase order data is incomplete.');
    }

    $commissionRate = getenv('QUOTE_COMMISSION_RATE') ?: '0.050000';
    commissionRateToMillionths($commissionRate);

    return [
        'processing_date' => date('Y-m-d'),
        'commission_rate' => $commissionRate,
    ];
}
