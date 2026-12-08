<?php

namespace Pterodactyl\Services\Raptor\Shop;

use InvalidArgumentException;

/** All persisted amounts use integer minor units; floats never enter pricing. */
final class Money
{
    public static function parse(string $amount): int
    {
        if (!preg_match('/^(0|[1-9][0-9]{0,7})(?:\.([0-9]{1,2}))?$/D', $amount, $m)) {
            throw new InvalidArgumentException('Enter a non-negative amount with at most two decimal places.');
        }
        return ((int) $m[1] * 100) + (int) str_pad($m[2] ?? '', 2, '0');
    }

    public static function format(int $minor): string
    {
        $negative = $minor < 0;
        $absolute = abs($minor);
        return ($negative ? '-' : '') . intdiv($absolute, 100) . '.' . str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Percentage is expressed in basis points: 1000 = 10%. */
    public static function discount(int $subtotal, string $kind, int $value): int
    {
        if ($subtotal < 0 || $subtotal > 9999999999 || $value < 0) {
            throw new InvalidArgumentException('Invalid discount amount.');
        }
        if ($kind === 'fixed') {
            return min($subtotal, $value);
        }
        if ($kind !== 'percentage' || $value > 10000) {
            throw new InvalidArgumentException('Invalid discount percentage.');
        }
        return min($subtotal, intdiv($subtotal * $value + 5000, 10000));
    }

    public static function invoice(int $subtotal, int $discount, int $taxBasisPoints): array
    {
        if ($subtotal < 0 || $subtotal > 9999999999 || $discount < 0 || $discount > $subtotal || $taxBasisPoints < 0 || $taxBasisPoints > 10000) {
            throw new InvalidArgumentException('Invalid invoice amounts.');
        }
        $net = $subtotal - $discount;
        $tax = intdiv($net * $taxBasisPoints + 5000, 10000);
        return ['subtotal' => $subtotal, 'discount' => $discount, 'net' => $net, 'tax' => $tax, 'total' => $net + $tax];
    }
}
