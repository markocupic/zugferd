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

enum UnitCode: string
{
    case PIECE = 'C62'; // Stück / Einheit
    case HOUR = 'HUR'; // Stunde
    case DAY = 'DAY'; // Tag
    case LITRE = 'LTR'; // Liter
    case KILOGRAM = 'KGM'; // Kilogramm
    case PACKAGE = 'PA'; // Paket
    case MONTH = 'MON'; // Monat
    case KILOMETER = 'KMT'; // Kilometer

    public function label(): string
    {
        return match ($this) {
            self::PIECE => 'Stück (C62)',
            self::HOUR => 'Stunde (HUR)',
            self::DAY => 'Tag (DAY)',
            self::LITRE => 'Liter (LTR)',
            self::KILOGRAM => 'Kilogramm (KGM)',
            self::PACKAGE => 'Paket (PA)',
            self::MONTH => 'Monat (MON)',
            self::KILOMETER => 'Kilometer (KMT)',
        };
    }
}
