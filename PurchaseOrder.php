<?php

session_start();

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/OrderClerkAuth.php';

$purchaseOrder = null;
$lineItems = [];
$pageError = '';
$purchaseOrderId = filter_var(
    $_GET['po_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($purchaseOrderId === false || $purchaseOrderId === null) {
    $pageError = 'Select a valid purchase order.';
} else {
    try {
        $pdo = getDatabaseConnection();
        requireOrderClerk($pdo);
        $purchaseOrderStatement = $pdo->prepare(
            'SELECT po.po_id, po.quote_id, po.quote_amount, po.final_discount, '
            . 'po.final_amount, po.processing_date, po.commission_rate, '
            . 'po.commission_amount, po.created_at, q.customer_id, q.contact, '
            . 'q.sales_person, eo.delivery_status '
            . 'FROM PurchaseOrders po '
            . 'INNER JOIN Quotes q ON q.quote_id = po.quote_id '
            . 'LEFT JOIN EmailOutbox eo ON eo.purchase_order_id = po.po_id '
            . 'WHERE po.po_id = :po_id'
        );
        $purchaseOrderStatement->execute([':po_id' => $purchaseOrderId]);
        $purchaseOrder = $purchaseOrderStatement->fetch();

        if (!$purchaseOrder) {
            $pageError = 'The purchase order was not found.';
        } else {
            $legacyPdo = getLegacyDatabaseConnection();
            $customerStatement = $legacyPdo->prepare(
                'SELECT name FROM customers WHERE id = :customer_id'
            );
            $customerStatement->execute([
                ':customer_id' => $purchaseOrder['customer_id'],
            ]);
            $customerName = $customerStatement->fetchColumn();
            $purchaseOrder['customer_name'] = $customerName
                ?: ('Customer #' . $purchaseOrder['customer_id']);

            $lineItemStatement = $pdo->prepare(
                'SELECT description, cost FROM PurchaseOrderLineItems '
                . 'WHERE purchase_order_id = :purchase_order_id '
                . 'ORDER BY purchase_order_line_item_id'
            );
            $lineItemStatement->execute([
                ':purchase_order_id' => $purchaseOrder['po_id'],
            ]);
            $lineItems = $lineItemStatement->fetchAll();
        }
    } catch (Throwable $error) {
        error_log('Purchase order page error: ' . $error->getMessage());
        $pageError = 'The purchase order could not be loaded. Verify the database '
            . 'configuration and migration.';
    }
}

function escapePurchaseOrderHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Order</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; color: #202124; }
        nav { margin-bottom: 1.5rem; }
        nav a { margin-right: 1rem; }
        table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
        th, td { border: 1px solid #bbb; padding: .55rem; text-align: left; }
        th { background: #f2f4f7; }
        .summary { max-width: 42rem; }
        .summary th { width: 45%; }
        .money { text-align: right; }
        .error { background: #ffe8e8; border: 1px solid #c62828; padding: .8rem; }
        .success { background: #e8f5e9; border: 1px solid #2e7d32; padding: .8rem; }
    </style>
</head>
<body>
    <nav>
        <a href="ConvertQuote.php">Convert another quote</a>
    </nav>

    <?php if ($pageError !== ''): ?>
        <h1>Purchase Order</h1>
        <p class="error"><?= escapePurchaseOrderHtml($pageError) ?></p>
    <?php elseif ($purchaseOrder): ?>
        <h1>Purchase Order #<?= escapePurchaseOrderHtml($purchaseOrder['po_id']) ?></h1>
        <p class="success">
            Quote #<?= escapePurchaseOrderHtml($purchaseOrder['quote_id']) ?> was converted
            and marked as ordered. The customer email is
            <?= escapePurchaseOrderHtml($purchaseOrder['delivery_status'] ?? 'pending') ?>.
        </p>

        <table class="summary">
            <tbody>
                <tr><th>Customer</th><td><?= escapePurchaseOrderHtml($purchaseOrder['customer_name']) ?></td></tr>
                <tr><th>Customer email</th><td><?= escapePurchaseOrderHtml($purchaseOrder['contact']) ?></td></tr>
                <tr><th>Sales associate</th><td><?= escapePurchaseOrderHtml($purchaseOrder['sales_person']) ?></td></tr>
                <tr><th>Processing date</th><td><?= escapePurchaseOrderHtml($purchaseOrder['processing_date']) ?></td></tr>
                <tr><th>Quote amount</th><td class="money">$<?= escapePurchaseOrderHtml(number_format((float) $purchaseOrder['quote_amount'], 2)) ?></td></tr>
                <tr><th>Final discount</th><td class="money">-$<?= escapePurchaseOrderHtml(number_format((float) $purchaseOrder['final_discount'], 2)) ?></td></tr>
                <tr><th>Final amount</th><td class="money"><strong>$<?= escapePurchaseOrderHtml(number_format((float) $purchaseOrder['final_amount'], 2)) ?></strong></td></tr>
                <tr><th>Commission rate</th><td><?= escapePurchaseOrderHtml(number_format((float) $purchaseOrder['commission_rate'] * 100, 2)) ?>%</td></tr>
                <tr><th>Commission amount</th><td class="money">$<?= escapePurchaseOrderHtml(number_format((float) $purchaseOrder['commission_amount'], 2)) ?></td></tr>
            </tbody>
        </table>

        <h2>Line items</h2>
        <table>
            <thead><tr><th>Description</th><th>Item price</th></tr></thead>
            <tbody>
            <?php foreach ($lineItems as $lineItem): ?>
                <tr>
                    <td><?= escapePurchaseOrderHtml($lineItem['description']) ?></td>
                    <td class="money">$<?= escapePurchaseOrderHtml(number_format((float) $lineItem['cost'], 2)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
