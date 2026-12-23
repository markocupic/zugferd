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

use Composer\InstalledVersions;
use Markocupic\Zugferd\Zugferd\En16931Generator;
use Markocupic\Zugferd\Zugferd\Invoice;
use Markocupic\Zugferd\Zugferd\InvoiceLine;
use Markocupic\Zugferd\Zugferd\Party;
use Markocupic\Zugferd\Zugferd\PaymentInfo;
use Markocupic\Zugferd\Zugferd\PaymentMeansCode;
use Markocupic\Zugferd\Zugferd\TaxCategory;
use Markocupic\Zugferd\Zugferd\UnitCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Contracts\Translation\TranslatorTrait;

class En16931GeneratorTest extends TestCase
{
    private const NS_RAM = 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100';

    #[DataProvider('invoiceProvider')]
    public function testGeneratesXmlThatIsValidAgainstTheOfficialSchema(Invoice $invoice): void
    {
        $document = new \DOMDocument();
        $document->loadXML($this->createGenerator()->generate($invoice));

        libxml_use_internal_errors(true);
        libxml_clear_errors();

        $isValid = $document->schemaValidate($this->getSchemaPath());
        $errors = array_map(static fn (\LibXMLError $error): string => trim($error->message), libxml_get_errors());

        libxml_clear_errors();
        libxml_use_internal_errors(false);

        $this->assertTrue($isValid, implode("\n", $errors));
    }

    /**
     * @return iterable<string, array{Invoice}>
     */
    public static function invoiceProvider(): iterable
    {
        yield 'paid, two VAT rates' => [self::createPaidInvoice()];

        $invoice = new Invoice('R-2', new \DateTimeImmutable('2026-02-22'), self::createSeller(), self::createBuyer(), 'EUR', new PaymentInfo(false, 'Überweisung', PaymentMeansCode::SEPA_CREDIT_TRANSFER, 'CH93 0076 2011 6238 5295 7', 'Example Company'));
        $invoice->setDueDate(new \DateTimeImmutable('2026-03-01'));
        $invoice->setDeliveryDate(new \DateTimeImmutable('2026-02-20'));
        $invoice->setBuyerReference('04011000-12345-06');
        $invoice->addLine(new InvoiceLine('Ticket', 1, UnitCode::PIECE, 44.00, 19.0));

        yield 'unpaid, credit transfer' => [$invoice];

        $invoice = new Invoice('R-3', new \DateTimeImmutable('2026-02-22'), self::createSeller(), self::createBuyer('DE123456789'), 'EUR');
        $invoice->addLine(new InvoiceLine('Consulting', 3, UnitCode::HOUR, 120.00, 0.0, TaxCategory::REVERSE_CHARGE));

        yield 'reverse charge' => [$invoice];

        $invoice = new Invoice('R-4', new \DateTimeImmutable('2026-02-22'), self::createSeller(null), self::createBuyer(), 'CHF');
        $invoice->addLine(new InvoiceLine('Course', 1, UnitCode::PIECE, 50.00, 0.0, TaxCategory::OUTSIDE_SCOPE));

        yield 'not subject to VAT' => [$invoice];
    }

    public function testUsesTheGuidelineOfTheEn16931Profile(): void
    {
        $xpath = $this->createXPath(self::createPaidInvoice());

        $this->assertSame('urn:cen.eu:en16931:2017', $xpath->evaluate('string(//ram:GuidelineSpecifiedDocumentContextParameter/ram:ID)'));
    }

    public function testEscapesSpecialCharacters(): void
    {
        $seller = new Party('Müller & Söhne AG', 'Example Street 1', '6000', 'Luzern', 'CH', null, 'CHE-123.456.789');
        $buyer = new Party('Max <Muster>', 'Customer Road 5', '10115', 'Berlin', 'DE');

        $invoice = new Invoice('R-1', new \DateTimeImmutable('2026-02-22'), $seller, $buyer, 'EUR');
        $invoice->addLine(new InvoiceLine('Ticket A & B', 1, UnitCode::PIECE, 10.00, 19.0));

        $xpath = $this->createXPath($invoice);

        $this->assertSame('Müller & Söhne AG', $xpath->evaluate('string(//ram:SellerTradeParty/ram:Name)'));
        $this->assertSame('Max <Muster>', $xpath->evaluate('string(//ram:BuyerTradeParty/ram:Name)'));
        $this->assertSame('Ticket A & B', $xpath->evaluate('string(//ram:SpecifiedTradeProduct/ram:Name)'));
    }

    public function testAddsOneVatBreakdownPerVatRate(): void
    {
        $xpath = $this->createXPath(self::createPaidInvoice());
        $settlement = '//ram:ApplicableHeaderTradeSettlement';

        $this->assertSame(2.0, $xpath->evaluate('count('.$settlement.'/ram:ApplicableTradeTax)'));

        // 2 x 100.00 at 19 % and 1.5 x 33.333 (= 50.00) at 7 %
        $this->assertSame('200.00', $xpath->evaluate('string('.$settlement.'/ram:ApplicableTradeTax[ram:RateApplicablePercent="19.00"]/ram:BasisAmount)'));
        $this->assertSame('38.00', $xpath->evaluate('string('.$settlement.'/ram:ApplicableTradeTax[ram:RateApplicablePercent="19.00"]/ram:CalculatedAmount)'));
        $this->assertSame('50.00', $xpath->evaluate('string('.$settlement.'/ram:ApplicableTradeTax[ram:RateApplicablePercent="7.00"]/ram:BasisAmount)'));
        $this->assertSame('3.50', $xpath->evaluate('string('.$settlement.'/ram:ApplicableTradeTax[ram:RateApplicablePercent="7.00"]/ram:CalculatedAmount)'));

        $summation = $settlement.'/ram:SpecifiedTradeSettlementHeaderMonetarySummation';

        $this->assertSame('250.00', $xpath->evaluate('string('.$summation.'/ram:LineTotalAmount)'));
        $this->assertSame('250.00', $xpath->evaluate('string('.$summation.'/ram:TaxBasisTotalAmount)'));
        $this->assertSame('41.50', $xpath->evaluate('string('.$summation.'/ram:TaxTotalAmount)'));
        $this->assertSame('EUR', $xpath->evaluate('string('.$summation.'/ram:TaxTotalAmount/@currencyID)'));
        $this->assertSame('291.50', $xpath->evaluate('string('.$summation.'/ram:GrandTotalAmount)'));
    }

    public function testPaidInvoiceHasNothingDue(): void
    {
        $xpath = $this->createXPath(self::createPaidInvoice());
        $summation = '//ram:SpecifiedTradeSettlementHeaderMonetarySummation';

        $this->assertSame('291.50', $xpath->evaluate('string('.$summation.'/ram:TotalPrepaidAmount)'));
        $this->assertSame('0.00', $xpath->evaluate('string('.$summation.'/ram:DuePayableAmount)'));
        $this->assertSame('68', $xpath->evaluate('string(//ram:SpecifiedTradeSettlementPaymentMeans/ram:TypeCode)'));
        $this->assertSame('PayPal', $xpath->evaluate('string(//ram:SpecifiedTradeSettlementPaymentMeans/ram:Information)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//ram:DueDateDateTime)'));
    }

    public function testUnpaidInvoiceHasTheDueDateAndTheAmountDue(): void
    {
        $invoice = new Invoice('R-2', new \DateTimeImmutable('2026-02-22'), self::createSeller(), self::createBuyer(), 'EUR');
        $invoice->setDueDate(new \DateTimeImmutable('2026-03-01'));
        $invoice->addLine(new InvoiceLine('Ticket', 1, UnitCode::PIECE, 44.00, 19.0));

        $xpath = $this->createXPath($invoice);

        $this->assertSame('20260301', $xpath->evaluate('string(//ram:DueDateDateTime/udt:DateTimeString)'));
        $this->assertSame('52.36', $xpath->evaluate('string(//ram:DuePayableAmount)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//ram:TotalPrepaidAmount)'));
    }

    public function testAddsTheExemptionReason(): void
    {
        $invoice = new Invoice('R-3', new \DateTimeImmutable('2026-02-22'), self::createSeller(), self::createBuyer('DE123456789'), 'EUR');
        $invoice->addLine(new InvoiceLine('Consulting', 3, UnitCode::HOUR, 120.00, 0.0, TaxCategory::REVERSE_CHARGE));

        $xpath = $this->createXPath($invoice);
        $tax = '//ram:ApplicableHeaderTradeSettlement/ram:ApplicableTradeTax';

        $this->assertSame('AE', $xpath->evaluate('string('.$tax.'/ram:CategoryCode)'));
        $this->assertSame('Reverse charge', $xpath->evaluate('string('.$tax.'/ram:ExemptionReason)'));
        $this->assertSame('0.00', $xpath->evaluate('string('.$tax.'/ram:CalculatedAmount)'));
    }

    public function testRejectsAnInvoiceWithoutLines(): void
    {
        $invoice = new Invoice('R-1', new \DateTimeImmutable(), self::createSeller(), self::createBuyer(), 'EUR');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one invoice line');

        $this->createGenerator()->generate($invoice);
    }

    public function testRequiresTheVatIdOfTheSeller(): void
    {
        $invoice = new Invoice('R-1', new \DateTimeImmutable(), self::createSeller(null), self::createBuyer(), 'EUR');
        $invoice->addLine(new InvoiceLine('Ticket', 1, UnitCode::PIECE, 44.00, 19.0));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('VAT ID of the seller');

        $this->createGenerator()->generate($invoice);
    }

    public function testRequiresTheVatIdOfTheBuyerForReverseCharge(): void
    {
        $invoice = new Invoice('R-1', new \DateTimeImmutable(), self::createSeller(), self::createBuyer(), 'EUR');
        $invoice->addLine(new InvoiceLine('Consulting', 1, UnitCode::HOUR, 120.00, 0.0, TaxCategory::REVERSE_CHARGE));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('VAT ID of the buyer');

        $this->createGenerator()->generate($invoice);
    }

    private static function createPaidInvoice(): Invoice
    {
        $invoice = new Invoice('R-1', new \DateTimeImmutable('2026-02-22'), self::createSeller(), self::createBuyer(), 'EUR', new PaymentInfo(true, 'PayPal', PaymentMeansCode::ONLINE_PAYMENT_SERVICE));
        $invoice->addLine(new InvoiceLine('Event Ticket', 2, UnitCode::PIECE, 100.00, 19.0));
        $invoice->addLine(new InvoiceLine('Book', 1.5, UnitCode::PIECE, 33.333, 7.0));

        return $invoice;
    }

    private static function createSeller(string|null $vatId = 'CHE-123.456.789'): Party
    {
        return new Party('Example Company', 'Example Street 1', '6000', 'Luzern', 'CH', 'info@example.com', $vatId);
    }

    private static function createBuyer(string|null $vatId = null): Party
    {
        return new Party('John Doe', 'Customer Road 5', '10115', 'Berlin', 'DE', 'john@example.com', $vatId);
    }

    private function createGenerator(): En16931Generator
    {
        $translator = new class() implements TranslatorInterface {
            use TranslatorTrait;
        };

        return new En16931Generator($translator);
    }

    private function createXPath(Invoice $invoice): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadXML($this->createGenerator()->generate($invoice));

        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('ram', self::NS_RAM);
        $xpath->registerNamespace('udt', 'urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100');

        return $xpath;
    }

    /**
     * The official XML schema of the profile EN 16931 is shipped with atgp/factur-x.
     */
    private function getSchemaPath(): string
    {
        $files = glob(InstalledVersions::getInstallPath('atgp/factur-x').'/xsd/factur-x/en16931/Factur-X_*_EN16931.xsd');

        $this->assertNotEmpty($files, 'The XML schema of the profile EN 16931 was not found.');

        return $files[0];
    }
}
