<?php

require_once __DIR__ . '/../QuoteCalculations.php';

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(
            STDERR,
            $message . ': expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true) . PHP_EOL
        );
        exit(1);
    }
}

assertSameValue(1234, moneyToCents('12.34'), 'Money conversion');
assertSameValue(1000, moneyToCents('10'), 'Whole-dollar conversion');
assertSameValue('12.34', centsToMoney(1234), 'Money formatting');
assertSameValue(1235, databaseMoneyToCents('12.345'), 'Legacy database money rounding');
assertSameValue(50000, commissionRateToMillionths('0.050000'), 'Rate conversion');
assertSameValue(500, calculateCommissionCents(10000, '0.050000'), 'Commission');
assertSameValue(417, calculateCommissionCents(8333, '0.050000'), 'Commission rounding');

try {
    moneyToCents('-1.00');
    fwrite(STDERR, "Negative money value was accepted.\n");
    exit(1);
} catch (InvalidArgumentException $error) {
    // Expected.
}

try {
    moneyToCents('1.001');
    fwrite(STDERR, "Money value with more than two decimals was accepted.\n");
    exit(1);
} catch (InvalidArgumentException $error) {
    // Expected.
}

try {
    commissionRateToMillionths('1.1');
    fwrite(STDERR, "Invalid commission rate was accepted.\n");
    exit(1);
} catch (InvalidArgumentException $error) {
    // Expected.
}

echo "Quote calculation tests passed.\n";
