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

class InvoiceLine
{
    public function __construct(
        public string $name,
        public float $quantity,
        public UnitCode $unitCode,
        // z. B. C62 = Stück
        public float $priceNet,
        // Einzelpreis netto
        public float $taxRate,
        public TaxCategory $taxCategory = TaxCategory::STANDARD,
    ) {
        $this->assertValid();
    }

    public function getLineNetTotal(): float
    {
        return $this->quantity * $this->priceNet;
    }

    public function getLineTaxAmount(): float
    {
        return $this->getLineNetTotal() * $this->taxRate / 100;
    }

    public function getLineGrossTotal(): float
    {
        return $this->getLineNetTotal() + $this->getLineTaxAmount();
    }

    private function assertValid(): void
    {
        if ($this->quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be > 0');
        }

        if ($this->priceNet < 0) {
            throw new \InvalidArgumentException('Net price must be >= 0');
        }

        if ($this->taxRate < 0) {
            throw new \InvalidArgumentException('Tax rate must be >= 0');
        }
    }
}
