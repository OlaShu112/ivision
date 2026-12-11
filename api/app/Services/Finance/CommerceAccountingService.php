<?php

namespace App\Services\Finance;

use DomainException;

class CommerceAccountingService
{
    public function reconcile(
        array $original,
        array $discounted
    ): array {
        $subtotal = (int) $original['net_minor'];

        $net = (int) $discounted['net_minor'];

        $tax = (int) $discounted['tax_minor'];

        $total = (int) $discounted['total_minor'];

        $discount = $subtotal - $net;

        if (
            $subtotal < 0 ||
            $net < 0 ||
            $tax < 0 ||
            $discount < 0 ||
            $total !== $net + $tax ||
            $total !== $subtotal - $discount + $tax
        ) {
            throw new DomainException(
                'Commerce accounting totals could not be reconciled.'
            );
        }

        return [
            'subtotal_minor' => $subtotal,
            'discount_minor' => $discount,
            'net_minor' => $net,
            'tax_minor' => $tax,
            'total_minor' => $total,

            'advertised_price_minor' =>
                $original['total_minor'],

            'advertised_discount_minor' =>
                $original['total_minor'] - $total,
        ];
    }
}
