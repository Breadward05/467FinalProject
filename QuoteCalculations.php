<?php

function moneyToCents(string $value): int
{
    $value = trim($value);

    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
        throw new InvalidArgumentException(
            'Money values must be nonnegative numbers with at most two decimal places.'
        );
    }

    $amount = (float) $value;

    if (!is_finite($amount)) {
        throw new InvalidArgumentException('Money value is too large.');
    }

    return (int) round($amount * 100, 0, PHP_ROUND_HALF_UP);
}

function centsToMoney(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}

function databaseMoneyToCents(string $value): int
{
    $value = trim($value);

    if (!preg_match('/^\d+(?:\.\d+)?$/', $value)) {
        throw new InvalidArgumentException('Stored money value is invalid.');
    }

    $amount = (float) $value;

    if (!is_finite($amount)) {
        throw new InvalidArgumentException('Stored money value is too large.');
    }

    return (int) round($amount * 100, 0, PHP_ROUND_HALF_UP);
}

function commissionRateToMillionths(string $rate): int
{
    $rate = trim($rate);

    if (!preg_match('/^(?:0(?:\.\d{1,6})?|1(?:\.0{1,6})?)$/', $rate)) {
        throw new InvalidArgumentException('Commission rate must be between 0 and 1.');
    }

    return (int) round((float) $rate * 1000000, 0, PHP_ROUND_HALF_UP);
}

function calculateCommissionCents(int $amountCents, string $commissionRate): int
{
    if ($amountCents < 0) {
        throw new InvalidArgumentException('Final amount cannot be negative.');
    }

    $rateMillionths = commissionRateToMillionths($commissionRate);

    return intdiv(($amountCents * $rateMillionths) + 500000, 1000000);
}
