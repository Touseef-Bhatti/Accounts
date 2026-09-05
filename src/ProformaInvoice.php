<?php

declare(strict_types=1);

namespace App;

class ProformaInvoice
{
    private static function number(mixed $value): float
    {
        return (float) str_replace(',', '', (string) $value);
    }

    public static function calculatedLineAmount(array $line): ?float
    {
        $unit = strtolower(trim((string) ($line['unit'] ?? '')));
        $basis = $unit === '25kg bag' ? ($line['bags'] ?? '') : ($line['quantity'] ?? '');
        if ($basis === '' || $basis === null) {
            return null;
        }

        $amount = $line['amount'] ?? '';
        if ($amount !== '') {
            return round(self::number($amount), 2);
        }

        return round(self::number($basis) * self::number($line['unit_price'] ?? 0), 2);
    }

    /** Calculate from the same nonempty rows that are persisted, retaining manual amounts. */
    public static function calculate(array $doc, array $lines): array
    {
        $subtotal = 0.0;
        foreach ($lines as $line) {
            if (trim((string) ($line['description'] ?? '')) === '') {
                continue;
            }
            $lineAmount = self::calculatedLineAmount($line);
            if ($lineAmount === null) {
                continue;
            }
            $subtotal += $lineAmount;
        }
        $doc['subtotal'] = round($subtotal, 2);
        $doc['discount'] = round(max(0, self::number($doc['discount'] ?? 0)), 2);
        $doc['gst_rate'] = round(min(100, max(0, self::number($doc['gst_rate'] ?? 0))), 2);
        $doc['freight'] = round(self::number($doc['freight'] ?? 0), 2);
        $taxable = max(0, $doc['subtotal'] - $doc['discount']);
        $doc['gst_amount'] = round($taxable * $doc['gst_rate'] / 100, 2);
        $doc['total'] = round($taxable + $doc['freight'] + $doc['gst_amount'], 2);
        $doc['insurance'] = 0;
        $doc['consignee_address'] = null;
        foreach (['country_origin', 'country_destination', 'port_loading', 'port_discharge', 'incoterms'] as $field) {
            $doc[$field] = trim((string) ($doc[$field] ?? ''));
        }
        return $doc;
    }
}
