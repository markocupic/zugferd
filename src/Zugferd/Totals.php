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
     * @param array<InvoiceLine> $lines
     */
    public function __construct(array $lines)
    {
        $this->lineTotal = 0.0;
        $this->taxTotal = 0.0;
        $this->grandTotal = 0.0;

        foreach ($lines as $line) {
            $this->lineTotal += $line->getLineNetTotal();
            $this->taxTotal += $line->getLineTaxAmount();
        }

        $this->grandTotal = $this->lineTotal + $this->taxTotal;

        $this->round();
    }

    private function round(): void
    {
        $this->lineTotal = round($this->lineTotal, 2);
        $this->taxTotal = round($this->taxTotal, 2);
        $this->grandTotal = round($this->grandTotal, 2);
    }
}
