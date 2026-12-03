<?php

session_start();

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/OrderClerkAuth.php';
require_once __DIR__ . '/QuoteCalculations.php';
require_once __DIR__ . '/ExternalProcessing.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pdo = null;
$legacyPdo = null;
$pageError = '';
$selectedQuote = null;
$selectedLineItems = [];
$sanctionedQuotes = [];

try {
    $pdo = getDatabaseConnection();
    requireOrderClerk($pdo);
    $legacyPdo = getLegacyDatabaseConnection();
} catch (Throwable $error) {
    error_log('Quote conversion connection error: ' . $error->getMessage());
    $pageError = 'The database connection is unavailable. Check the configuration.';
}

if ($pdo instanceof PDO
    && $legacyPdo instanceof PDO
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (!is_string($submittedToken)
            || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            throw new RuntimeException('The form expired. Refresh the page and try again.');
        }

        $quoteId = filter_var(
            $_POST['quote_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($quoteId === false) {
            throw new RuntimeException('Select a valid quote.');
        }

        if (!isset($_POST['customer_approved'])) {
            throw new RuntimeException(
                'Confirm that the customer approved the quote outside the system.'
            );
        }

        $discountCents = moneyToCents((string) ($_POST['final_discount'] ?? '0'));

        $pdo->beginTransaction();

        $quoteStatement = $pdo->prepare(
            'SELECT quote_id, quote_status, creation_date, sales_person, '
            . 'customer_id, price, contact, secret_notes '
            . 'FROM Quotes WHERE quote_id = :quote_id FOR UPDATE'
        );
        $quoteStatement->execute([':quote_id' => $quoteId]);
        $quote = $quoteStatement->fetch();

        if (!$quote) {
            throw new RuntimeException('The selected quote does not exist.');
        }

        if ($quote['quote_status'] !== 'sanctioned') {
            throw new RuntimeException('Only sanctioned quotes can be converted.');
        }

        $customer = findLegacyCustomer($legacyPdo, (int) $quote['customer_id']);

        if (!$customer) {
            throw new RuntimeException('The customer attached to this quote was not found.');
        }

        if (!filter_var($quote['contact'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('The quote needs a valid customer email address.');
        }

        $lineItemStatement = $pdo->prepare(
            'SELECT line_item_id, description, cost '
            . 'FROM LineItems WHERE quote_id = :quote_id ORDER BY line_item_id'
        );
        $lineItemStatement->execute([':quote_id' => $quoteId]);
        $lineItems = $lineItemStatement->fetchAll();

        if (!$lineItems) {
            throw new RuntimeException('The quote must contain at least one line item.');
        }

        $quoteAmountCents = moneyToCents((string) $quote['price']);

        if ($quoteAmountCents <= 0) {
            throw new RuntimeException('The sanctioned quote amount must be greater than zero.');
        }

        if ($discountCents > $quoteAmountCents) {
            throw new RuntimeException('The final discount cannot exceed the quote amount.');
        }

        $finalAmountCents = $quoteAmountCents - $discountCents;

        if ($finalAmountCents <= 0) {
            throw new RuntimeException('The final purchase-order amount must be greater than zero.');
        }

        $externalResult = processPurchaseOrderExternally([
            'quote_id' => $quoteId,
            'final_amount' => centsToMoney($finalAmountCents),
        ]);
        $commissionRate = $externalResult['commission_rate'];
        $commissionCents = calculateCommissionCents(
            $finalAmountCents,
            $commissionRate
        );

        $insertPurchaseOrder = $pdo->prepare(
            'INSERT INTO PurchaseOrders '
            . '(quote_id, quote_amount, final_discount, final_amount, '
            . 'processing_date, commission_rate, commission_amount) '
            . 'VALUES (:quote_id, :quote_amount, :final_discount, :final_amount, '
            . ':processing_date, :commission_rate, :commission_amount)'
        );
        $insertPurchaseOrder->execute([
            ':quote_id' => $quoteId,
            ':quote_amount' => centsToMoney($quoteAmountCents),
            ':final_discount' => centsToMoney($discountCents),
            ':final_amount' => centsToMoney($finalAmountCents),
            ':processing_date' => $externalResult['processing_date'],
            ':commission_rate' => $commissionRate,
            ':commission_amount' => centsToMoney($commissionCents),
        ]);
        $purchaseOrderId = (int) $pdo->lastInsertId();

        $insertPurchaseOrderLine = $pdo->prepare(
            'INSERT INTO PurchaseOrderLineItems '
            . '(purchase_order_id, description, cost) '
            . 'VALUES (:purchase_order_id, :description, :cost)'
        );

        foreach ($lineItems as $lineItem) {
            $insertPurchaseOrderLine->execute([
                ':purchase_order_id' => $purchaseOrderId,
                ':description' => $lineItem['description'],
                ':cost' => centsToMoney(
                    databaseMoneyToCents((string) $lineItem['cost'])
                ),
            ]);
        }

        $updateQuote = $pdo->prepare(
            "UPDATE Quotes SET quote_status = 'ordered', price = :final_amount, "
            . 'commission = :commission_amount '
            . "WHERE quote_id = :quote_id AND quote_status = 'sanctioned'"
        );
        $updateQuote->execute([
            ':final_amount' => centsToMoney($finalAmountCents),
            ':commission_amount' => centsToMoney($commissionCents),
            ':quote_id' => $quoteId,
        ]);

        if ($updateQuote->rowCount() !== 1) {
            throw new RuntimeException('The quote changed before it could be converted.');
        }

        $associateStatement = $pdo->prepare(
            'SELECT username FROM users WHERE username = :username FOR UPDATE'
        );
        $associateStatement->execute([':username' => $quote['sales_person']]);

        if (!$associateStatement->fetch()) {
            throw new RuntimeException(
                'The sales associate on this quote could not be found.'
            );
        }

        $updateAssociate = $pdo->prepare(
            'UPDATE users SET commission = '
            . 'COALESCE(commission, 0) + :commission_amount '
            . 'WHERE username = :username'
        );
        $updateAssociate->execute([
            ':commission_amount' => centsToMoney($commissionCents),
            ':username' => $quote['sales_person'],
        ]);

        $emailLines = [
            'Purchase order #' . $purchaseOrderId,
            'Quote #' . $quoteId,
            'Customer: ' . $customer['name'],
            '',
            'Items:',
        ];

        foreach ($lineItems as $lineItem) {
            $emailLines[] = '- ' . $lineItem['description'] . ': $'
                . centsToMoney(databaseMoneyToCents((string) $lineItem['cost']));
        }

        $emailLines[] = '';
        $emailLines[] = 'Quote amount: $' . centsToMoney($quoteAmountCents);
        $emailLines[] = 'Final discount: $' . centsToMoney($discountCents);
        $emailLines[] = 'Final amount: $' . centsToMoney($finalAmountCents);
        $emailLines[] = 'Processing date: ' . $externalResult['processing_date'];

        $queueEmail = $pdo->prepare(
            'INSERT INTO EmailOutbox '
            . '(purchase_order_id, recipient, subject, body, delivery_status) '
            . "VALUES (:purchase_order_id, :recipient, :subject, :body, 'pending')"
        );
        $queueEmail->execute([
            ':purchase_order_id' => $purchaseOrderId,
            ':recipient' => $quote['contact'],
            ':subject' => 'Purchase order #' . $purchaseOrderId,
            ':body' => implode("\n", $emailLines),
        ]);

        $pdo->commit();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: PurchaseOrder.php?po_id=' . $purchaseOrderId);
        exit;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($error instanceof PDOException) {
            error_log('Quote conversion database error: ' . $error->getMessage());
            $pageError = 'The quote could not be converted. Verify that the database '
                . 'migration was applied and try again.';
        } else {
            $pageError = $error->getMessage();
        }
    }
}

if ($pdo instanceof PDO && $legacyPdo instanceof PDO) {
    try {
        $listStatement = $pdo->query(
            "SELECT quote_id, creation_date, sales_person, customer_id, price, contact "
            . "FROM Quotes WHERE quote_status = 'sanctioned' "
            . 'ORDER BY creation_date, quote_id'
        );
        $sanctionedQuotes = $listStatement->fetchAll();

        foreach ($sanctionedQuotes as &$sanctionedQuote) {
            $customer = findLegacyCustomer(
                $legacyPdo,
                (int) $sanctionedQuote['customer_id']
            );
            $sanctionedQuote['customer_name'] = $customer['name']
                ?? ('Customer #' . $sanctionedQuote['customer_id']);
        }
        unset($sanctionedQuote);

        $selectedQuoteId = filter_var(
            $_GET['quote_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($selectedQuoteId !== false && $selectedQuoteId !== null) {
            $selectedStatement = $pdo->prepare(
                'SELECT quote_id, creation_date, sales_person, customer_id, '
                . 'price, contact, secret_notes FROM Quotes '
                . "WHERE quote_id = :quote_id AND quote_status = 'sanctioned'"
            );
            $selectedStatement->execute([':quote_id' => $selectedQuoteId]);
            $selectedQuote = $selectedStatement->fetch();

            if ($selectedQuote) {
                $customer = findLegacyCustomer(
                    $legacyPdo,
                    (int) $selectedQuote['customer_id']
                );
                $selectedQuote['customer_name'] = $customer['name']
                    ?? ('Customer #' . $selectedQuote['customer_id']);

                $lineItemStatement = $pdo->prepare(
                    'SELECT description, cost FROM LineItems '
                    . 'WHERE quote_id = :quote_id ORDER BY line_item_id'
                );
                $lineItemStatement->execute([':quote_id' => $selectedQuoteId]);
                $selectedLineItems = $lineItemStatement->fetchAll();
            } elseif ($pageError === '') {
                $pageError = 'That sanctioned quote is no longer available.';
            }
        }
    } catch (PDOException $error) {
        error_log('Quote conversion page database error: ' . $error->getMessage());
        $pageError = 'Quotes could not be loaded. Verify the database configuration.';
    }
}

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function findLegacyCustomer(PDO $legacyPdo, int $customerId): ?array
{
    $statement = $legacyPdo->prepare(
        'SELECT id, name, city, street, contact FROM customers WHERE id = :customer_id'
    );
    $statement->execute([':customer_id' => $customerId]);
    $customer = $statement->fetch();

    return $customer ?: null;
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Convert Quote to Purchase Order</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; color: #202124; }
        nav { margin-bottom: 1.5rem; }
        nav a { margin-right: 1rem; }
        table { border-collapse: collapse; width: 100%; margin: 1rem 0 2rem; }
        th, td { border: 1px solid #bbb; padding: .55rem; text-align: left; }
        th { background: #f2f4f7; }
        .error { background: #ffe8e8; border: 1px solid #c62828; padding: .8rem; }
        .card { border: 1px solid #bbb; border-radius: 6px; padding: 1rem; margin-top: 1.5rem; }
        .money { text-align: right; }
        label { display: block; margin: .8rem 0; }
        input[type="number"] { padding: .35rem; width: 10rem; }
        button, .button { background: #2457a7; border: 0; border-radius: 4px; color: white;
            display: inline-block; padding: .5rem .8rem; text-decoration: none; cursor: pointer; }
        .muted { color: #666; }
    </style>
</head>
<body>
    <nav>
        <strong>Convert quote to PO</strong>
    </nav>

    <h1>Convert Quote to Purchase Order</h1>
    <p class="muted">Signed in as <?= escapeHtml($_SESSION['username']) ?></p>

    <?php if ($pageError !== ''): ?>
        <p class="error"><?= escapeHtml($pageError) ?></p>
    <?php endif; ?>

    <h2>Sanctioned quotes</h2>

    <?php if (!$sanctionedQuotes): ?>
        <p>No sanctioned quotes are ready for conversion.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Quote</th>
                    <th>Date</th>
                    <th>Sales associate</th>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Amount</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sanctionedQuotes as $quote): ?>
                <tr>
                    <td><?= escapeHtml($quote['quote_id']) ?></td>
                    <td><?= escapeHtml($quote['creation_date']) ?></td>
                    <td><?= escapeHtml($quote['sales_person']) ?></td>
                    <td><?= escapeHtml($quote['customer_name']) ?></td>
                    <td><?= escapeHtml($quote['contact']) ?></td>
                    <td class="money">$<?= escapeHtml(number_format((float) $quote['price'], 2)) ?></td>
                    <td>
                        <a class="button" href="ConvertQuote.php?quote_id=<?= escapeHtml($quote['quote_id']) ?>">
                            Select
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ($selectedQuote): ?>
        <section class="card">
            <h2>Quote #<?= escapeHtml($selectedQuote['quote_id']) ?></h2>
            <p>
                <strong>Customer:</strong> <?= escapeHtml($selectedQuote['customer_name']) ?><br>
                <strong>Email:</strong> <?= escapeHtml($selectedQuote['contact']) ?><br>
                <strong>Sales associate:</strong> <?= escapeHtml($selectedQuote['sales_person']) ?><br>
                <strong>Sanctioned amount:</strong>
                $<?= escapeHtml(number_format((float) $selectedQuote['price'], 2)) ?>
            </p>

            <table>
                <thead><tr><th>Description</th><th>Item price</th></tr></thead>
                <tbody>
                <?php foreach ($selectedLineItems as $lineItem): ?>
                    <tr>
                        <td><?= escapeHtml($lineItem['description']) ?></td>
                        <td class="money">$<?= escapeHtml(number_format((float) $lineItem['cost'], 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (!empty($selectedQuote['secret_notes'])): ?>
                <details>
                    <summary>Internal notes</summary>
                    <p><?= nl2br(escapeHtml($selectedQuote['secret_notes'])) ?></p>
                </details>
            <?php endif; ?>

            <form method="post" action="ConvertQuote.php">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="quote_id" value="<?= escapeHtml($selectedQuote['quote_id']) ?>">

                <label>
                    Final discount (optional, dollar amount)
                    <input type="number" name="final_discount" value="0.00" min="0"
                        max="<?= escapeHtml($selectedQuote['price']) ?>" step="0.01" required>
                </label>

                <label>
                    <input type="checkbox" name="customer_approved" value="1" required>
                    I confirm the customer approved this quote outside the system.
                </label>

                <button type="submit">Convert to purchase order</button>
            </form>
        </section>
    <?php endif; ?>
</body>
</html>
