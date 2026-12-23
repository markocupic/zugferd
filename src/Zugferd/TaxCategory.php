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
 * VAT category codes allowed by EN 16931 (subset of UNTDID 5305).
 *
 * A reduced VAT rate is not a category of its own: use STANDARD together with
 * the reduced rate (e.g. 7.0).
 */
enum TaxCategory: string
{
    case STANDARD = 'S'; // Standard rate (also reduced rates)
    case ZERO = 'Z'; // Zero rated goods (0%)
    case EXEMPT = 'E'; // Exempt from tax
    case REVERSE_CHARGE = 'AE'; // Reverse charge
    case INTRA_COMMUNITY = 'K'; // Intra-community supply
    case EXPORT = 'G'; // Export outside the EU
    case OUTSIDE_SCOPE = 'O'; // Outside the scope of tax
    case CANARY_ISLANDS = 'L'; // Canary Islands general indirect tax (IGIC)
    case CEUTA_MELILLA = 'M'; // Tax for Ceuta and Melilla (IPSI)

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Standard rate (S)',
            self::ZERO => 'Zero rate (Z)',
            self::EXEMPT => 'Exempt (E)',
            self::REVERSE_CHARGE => 'Reverse charge (AE)',
            self::INTRA_COMMUNITY => 'Intra-community supply (K)',
            self::EXPORT => 'Export (G)',
            self::OUTSIDE_SCOPE => 'Outside scope (O)',
            self::CANARY_ISLANDS => 'Canary Islands IGIC (L)',
            self::CEUTA_MELILLA => 'Ceuta and Melilla IPSI (M)',
        };
    }

    /**
     * The VAT rate of these categories must be 0.
     */
    public function requiresZeroRate(): bool
    {
        return match ($this) {
            self::ZERO, self::EXEMPT, self::REVERSE_CHARGE, self::INTRA_COMMUNITY, self::EXPORT, self::OUTSIDE_SCOPE => true,
            default => false,
        };
    }

    /**
     * EN 16931 requires an exemption reason for these categories.
     */
    public function requiresExemptionReason(): bool
    {
        return null !== $this->defaultExemptionReason();
    }

    /**
     * The exemption reason that is used if the invoice line does not provide one.
     */
    public function defaultExemptionReason(): string|null
    {
        return match ($this) {
            self::EXEMPT => 'Exempt from VAT',
            self::REVERSE_CHARGE => 'Reverse charge',
            self::INTRA_COMMUNITY => 'Intra-community supply',
            self::EXPORT => 'Export outside the EU',
            self::OUTSIDE_SCOPE => 'Not subject to VAT',
            default => null,
        };
    }

    public static function fromTaxRate(float $rate): self
    {
        return match (true) {
            0.0 === $rate => self::ZERO,
            default => self::STANDARD,
        };
    }
}
