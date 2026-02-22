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
    public function __construct(
        public bool $isPaid,
        public string $method, // z. B. "PayPal", "Stripe", "Bar", "Überweisung"
    ) {
    }
}
