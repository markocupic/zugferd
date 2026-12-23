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
        // Begründung der Steuerbefreiung (nur für die Kategorien E, AE, K, G und O)
        public string|null $taxExemptionReason = null,
    ) {
        $this->assertValid();
    }

    public function getLineNetTotal(): float
    {
        return round($this->quantity * $this->priceNet, 2);
    }

    public function getLineTaxAmount(): float
    {
        return round($this->getLineNetTotal() * $this->taxRate / 100, 2);
    }

    public function getLineGrossTotal(): float
    {
        return round($this->getLineNetTotal() + $this->getLineTaxAmount(), 2);
    }

    /**
     * The exemption reason of the line or the default reason of its VAT category.
     */
    public function getTaxExemptionReason(): string|null
    {
        if (!$this->taxCategory->requiresExemptionReason()) {
            return null;
        }

        if (null !== $this->taxExemptionReason && '' !== trim($this->taxExemptionReason)) {
            return trim($this->taxExemptionReason);
        }

        return $this->taxCategory->defaultExemptionReason();
    }

    private function assertValid(): void
    {
        if ('' === trim($this->name)) {
            throw new \InvalidArgumentException('The name of the invoice line must not be empty.');
        }

        if ($this->quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be > 0');
        }

        if ($this->priceNet < 0) {
            throw new \InvalidArgumentException('Net price must be >= 0');
        }

        if ($this->taxRate < 0) {
            throw new \InvalidArgumentException('Tax rate must be >= 0');
        }

        if ($this->taxCategory->requiresZeroRate() && 0.0 !== $this->taxRate) {
            throw new \InvalidArgumentException(\sprintf('The tax rate of the VAT category "%s" must be 0.', $this->taxCategory->value));
        }

        if (TaxCategory::STANDARD === $this->taxCategory && 0.0 === $this->taxRate) {
            throw new \InvalidArgumentException('The tax rate of the VAT category "S" must be greater than 0. Use TaxCategory::ZERO for zero rated lines.');
        }
    }
}
