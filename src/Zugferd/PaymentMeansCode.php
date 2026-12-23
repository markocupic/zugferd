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
 * Payment means type codes (UNTDID 4461), as far as they are commonly used.
 */
enum PaymentMeansCode: string
{
    case NOT_DEFINED = '1'; // Instrument not defined
    case CASH = '10';
    case CHEQUE = '20';
    case CREDIT_TRANSFER = '30';
    case PAYMENT_TO_BANK_ACCOUNT = '42';
    case BANK_CARD = '48';
    case DIRECT_DEBIT = '49';
    case CREDIT_CARD = '54';
    case SEPA_CREDIT_TRANSFER = '58';
    case SEPA_DIRECT_DEBIT = '59';
    case ONLINE_PAYMENT_SERVICE = '68'; // e.g. PayPal, Stripe
    case MUTUALLY_DEFINED = 'ZZZ';

    /**
     * EN 16931 requires the account of the payee for credit transfers.
     */
    public function requiresIban(): bool
    {
        return match ($this) {
            self::CREDIT_TRANSFER, self::PAYMENT_TO_BANK_ACCOUNT, self::SEPA_CREDIT_TRANSFER => true,
            default => false,
        };
    }
}
