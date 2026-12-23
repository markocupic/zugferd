<?php

declare(strict_types=1);

/*
 * This file is part of Zugferd.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/zugferd
 */

namespace Markocupic\Zugferd\Zugferd;

/**
 * VAT breakdown: one entry per VAT category and VAT rate of an invoice.
 */
class TaxBreakdown
{
    public function __construct(
        public TaxCategory $taxCategory,
        public float $taxRate,
        // Summe der Nettobeträge
        public float $basisAmount,
        // Steuerbetrag
        public float $taxAmount,
        public string|null $exemptionReason = null,
    ) {
    }
}
