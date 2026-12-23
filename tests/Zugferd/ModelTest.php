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

namespace Markocupic\Zugferd\Tests\Zugferd;

use Markocupic\Zugferd\Zugferd\InvoiceLine;
use Markocupic\Zugferd\Zugferd\PaymentInfo;
use Markocupic\Zugferd\Zugferd\PaymentMeansCode;
use Markocupic\Zugferd\Zugferd\TaxCategory;
use Markocupic\Zugferd\Zugferd\Totals;
use Markocupic\Zugferd\Zugferd\UnitCode;
use PHPUnit\Framework\TestCase;

class ModelTest extends TestCase
{
    public function testCalculatesTheVatPerCategoryAndRate(): void
    {
        $totals = new Totals([
            new InvoiceLine('A', 1, UnitCode::PIECE, 0.99, 19.0),
            new InvoiceLine('B', 1, UnitCode::PIECE, 0.99, 19.0),
            new InvoiceLine('C', 1, UnitCode::PIECE, 0.99, 19.0),
            new InvoiceLine('D', 2, UnitCode::PIECE, 10.00, 7.0),
        ]);

        $this->assertCount(2, $totals->taxBreakdowns);
        $this->assertSame(2.97, $totals->taxBreakdowns[0]->basisAmount);

        // 2.97 x 19 % = 0.56 (three times 0.19 would be 0.57)
        $this->assertSame(0.56, $totals->taxBreakdowns[0]->taxAmount);
        $this->assertSame(1.40, $totals->taxBreakdowns[1]->taxAmount);

        $this->assertSame(22.97, $totals->lineTotal);
        $this->assertSame(1.96, $totals->taxTotal);
        $this->assertSame(24.93, $totals->grandTotal);
    }

    public function testStandardRateMustBeGreaterThanZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InvoiceLine('A', 1, UnitCode::PIECE, 10.00, 0.0);
    }

    public function testExemptCategoriesMustHaveTheRateZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InvoiceLine('A', 1, UnitCode::PIECE, 10.00, 19.0, TaxCategory::REVERSE_CHARGE);
    }

    public function testUsesTheDefaultExemptionReason(): void
    {
        $line = new InvoiceLine('A', 1, UnitCode::PIECE, 10.00, 0.0, TaxCategory::EXPORT);

        $this->assertSame('Export outside the EU', $line->getTaxExemptionReason());

        $line = new InvoiceLine('A', 1, UnitCode::PIECE, 10.00, 0.0, TaxCategory::EXEMPT, 'Exempt according to § 4 UStG');

        $this->assertSame('Exempt according to § 4 UStG', $line->getTaxExemptionReason());

        $line = new InvoiceLine('A', 1, UnitCode::PIECE, 10.00, 19.0);

        $this->assertNull($line->getTaxExemptionReason());
    }

    public function testCreditTransferRequiresAnIban(): void
    {
        $paymentInfo = new PaymentInfo(false, 'Überweisung', PaymentMeansCode::SEPA_CREDIT_TRANSFER, 'ch93 0076 2011 6238 5295 7');

        $this->assertSame('CH9300762011623852957', $paymentInfo->iban);

        $this->expectException(\InvalidArgumentException::class);

        new PaymentInfo(false, 'Überweisung', PaymentMeansCode::SEPA_CREDIT_TRANSFER);
    }
}
