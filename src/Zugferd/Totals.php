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

class Totals
{
    public float $lineTotal;

    public float $taxTotal;

    public float $grandTotal;

    /**
     * @var list<TaxBreakdown>
     */
    public array $taxBreakdowns = [];

    /**
     * @param array<InvoiceLine> $lines
     */
    public function __construct(array $lines)
    {
        $this->lineTotal = 0.0;
        $this->taxTotal = 0.0;

        // EN 16931: The VAT is calculated per VAT category and VAT rate, not per line.
        $groups = [];

        foreach ($lines as $line) {
            $this->lineTotal += $line->getLineNetTotal();

            $key = $line->taxCategory->value.'|'.number_format($line->taxRate, 2, '.', '');

            $groups[$key] ??= new TaxBreakdown($line->taxCategory, $line->taxRate, 0.0, 0.0, $line->getTaxExemptionReason());
            $groups[$key]->basisAmount += $line->getLineNetTotal();
        }

        foreach ($groups as $breakdown) {
            $breakdown->basisAmount = round($breakdown->basisAmount, 2);
            $breakdown->taxAmount = round($breakdown->basisAmount * $breakdown->taxRate / 100, 2);

            $this->taxTotal += $breakdown->taxAmount;
        }

        $this->taxBreakdowns = array_values($groups);

        $this->lineTotal = round($this->lineTotal, 2);
        $this->taxTotal = round($this->taxTotal, 2);
        $this->grandTotal = round($this->lineTotal + $this->taxTotal, 2);
    }
}
