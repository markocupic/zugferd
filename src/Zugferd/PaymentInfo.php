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

class PaymentInfo
{
    public string|null $iban;

    public function __construct(
        public bool $isPaid,
        public string $method, // z. B. "PayPal", "Stripe", "Bar", "Überweisung"
        public PaymentMeansCode $meansCode = PaymentMeansCode::NOT_DEFINED,
        string|null $iban = null, // Konto des Zahlungsempfängers
        public string|null $accountName = null, // Kontoinhaber
    ) {
        $this->iban = null !== $iban ? strtoupper(str_replace(' ', '', $iban)) : null;

        $this->assertValid();
    }

    private function assertValid(): void
    {
        if (null !== $this->iban && !preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $this->iban)) {
            throw new \InvalidArgumentException('Invalid IBAN: '.$this->iban);
        }

        if ($this->meansCode->requiresIban() && null === $this->iban) {
            throw new \InvalidArgumentException(\sprintf('The payment means code "%s" requires an IBAN.', $this->meansCode->value));
        }
    }
}
