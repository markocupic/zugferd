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

class Invoice
{
    public \DateTimeInterface|null $dueDate = null;

    // Liefer- bzw. Leistungsdatum
    public \DateTimeInterface|null $deliveryDate = null;

    // Käuferreferenz (z. B. Leitweg-ID, für XRechnung zwingend)
    public string|null $buyerReference = null;

    /**
     * @var array<InvoiceLine>
     */
    private array $lines = [];

    public function __construct(
        public string $number,
        public \DateTimeInterface $issueDate,
        public Party $seller,
        public Party $buyer,
        public string $currencyCode,
        public PaymentInfo $paymentInfo = new PaymentInfo(false, ''), // Default: nicht bezahlt
    ) {
    }

    /**
     * Fälligkeitsdatum.
     */
    public function setDueDate(\DateTimeInterface $date): void
    {
        $this->dueDate = $date;
    }

    /**
     * Liefer- bzw. Leistungsdatum.
     */
    public function setDeliveryDate(\DateTimeInterface $date): void
    {
        $this->deliveryDate = $date;
    }

    public function setBuyerReference(string $buyerReference): void
    {
        $this->buyerReference = $buyerReference;
    }

    public function calculateTotals(): Totals
    {
        return new Totals($this->lines);
    }

    /**
     * @return array<InvoiceLine>
     */
    public function getLines(): array
    {
        return $this->lines;
    }

    public function addLine(InvoiceLine $line): void
    {
        $this->lines[] = $line;
    }

    public function isPaid(): bool
    {
        return $this->paymentInfo->isPaid;
    }

    public function getPaymentMethod(): string
    {
        return $this->paymentInfo->method;
    }
}
