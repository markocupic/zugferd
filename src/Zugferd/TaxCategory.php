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

enum TaxCategory: string
{
    case STANDARD = 'S'; // Standard rate
    case REDUCED = 'AA'; // Reduced rate
    case ZERO = 'Z'; // Zero rate (0%)
    case EXEMPT = 'E'; // Exempt from tax
    case REVERSE_CHARGE = 'AE'; // Reverse-charge
    case INTRA_COMMUNITY = 'K'; // Intra-EU supply
    case EXPORT = 'G'; // Export outside EU
    case OUTSIDE_SCOPE = 'O'; // Outside scope of tax

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Standard rate (S)',
            self::REDUCED => 'Reduced rate (AA)',
            self::ZERO => 'Zero rate (Z)',
            self::EXEMPT => 'Exempt (E)',
            self::REVERSE_CHARGE => 'Reverse charge (AE)',
            self::INTRA_COMMUNITY => 'Intra-community supply (K)',
            self::EXPORT => 'Export (G)',
            self::OUTSIDE_SCOPE => 'Outside scope (O)',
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
