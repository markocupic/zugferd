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

class Party
{
    public function __construct(
        public string $name,
        public string $street,
        public string $zip,
        public string $city,
        public string $countryCode,
        public string|null $email = null,
        public string|null $vatId = null, // Umsatzsteuer-ID/VAT-ID
    ) {
        $this->assertValid();
    }

    private function assertValid(): void
    {
        if ('' === $this->name) {
            throw new \InvalidArgumentException('Party name must not be empty.');
        }

        if ('' === $this->street) {
            throw new \InvalidArgumentException('Street must not be empty.');
        }

        if (!preg_match('/^[0-9A-Za-z\- ]+$/', $this->zip)) {
            throw new \InvalidArgumentException('ZIP code contains invalid characters.');
        }

        if ('' === $this->city) {
            throw new \InvalidArgumentException('City must not be empty.');
        }

        if (!preg_match('/^[A-Z]{2}$/', $this->countryCode)) {
            throw new \InvalidArgumentException('Country code must be ISO 3166-1 alpha-2.');
        }

        if (null !== $this->email && '' !== $this->email) {
            if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Invalid email address: '.$this->email);
            }
        }

        // Umsatzsteuer-ID: optional, aber wenn gesetzt → validieren
        if (null !== $this->vatId && '' !== $this->vatId) {
            $vat = $this->vatId;

            // Schweizer UID/MWST
            $regexCH = '/^CHE[- ]?[0-9]{3}\.[0-9]{3}\.[0-9]{3}(?:\s?MWST)?$/';

            // EU VAT-ID (z. B. DE123456789)
            $regexEU = '/^[A-Z]{2}[A-Za-z0-9 .\-]{2,}$/';

            if (!preg_match($regexCH, $vat) && !preg_match($regexEU, $vat)) {
                throw new \InvalidArgumentException('Invalid VAT ID format: '.$vat);
            }
        }
    }
}
