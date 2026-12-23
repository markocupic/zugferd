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

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Generates the XML (UN/CEFACT Cross Industry Invoice) of a ZUGFeRD / Factur-X
 * invoice in the profile EN 16931.
 */
readonly class En16931Generator
{
    public const GUIDELINE_ID = 'urn:cen.eu:en16931:2017';

    private const NS_RSM = 'urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100';

    private const NS_RAM = 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100';

    private const NS_UDT = 'urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100';

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if the invoice violates a rule of EN 16931
     */
    public function generate(Invoice $invoice): string
    {
        $this->assertValid($invoice);

        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        $rsm = $xml->createElement('rsm:CrossIndustryInvoice');
        $rsm->setAttribute('xmlns:rsm', self::NS_RSM);
        $rsm->setAttribute('xmlns:ram', self::NS_RAM);
        $rsm->setAttribute('xmlns:udt', self::NS_UDT);
        $xml->appendChild($rsm);

        $this->appendContext($rsm);
        $this->appendHeader($rsm, $invoice);
        $this->appendTradeTransaction($rsm, $invoice);

        return $xml->saveXML();
    }

    private function assertValid(Invoice $invoice): void
    {
        $lines = $invoice->getLines();

        if ([] === $lines) {
            throw new \InvalidArgumentException('An invoice must have at least one invoice line.');
        }

        if ('' === trim($invoice->number)) {
            throw new \InvalidArgumentException('The invoice number must not be empty.');
        }

        if (!preg_match('/^[A-Z]{3}$/', $invoice->currencyCode)) {
            throw new \InvalidArgumentException('The currency code must be an ISO 4217 code (e.g. EUR).');
        }

        $categories = [];

        foreach ($lines as $line) {
            $categories[$line->taxCategory->value] = $line->taxCategory;
        }

        $hasSellerVatId = null !== $invoice->seller->vatId && '' !== $invoice->seller->vatId;
        $hasBuyerVatId = null !== $invoice->buyer->vatId && '' !== $invoice->buyer->vatId;

        if (isset($categories[TaxCategory::OUTSIDE_SCOPE->value])) {
            // BR-O-02 to BR-O-04, BR-O-11 to BR-O-14
            if (\count($categories) > 1) {
                throw new \InvalidArgumentException('An invoice with the VAT category "O" must not contain lines with another VAT category.');
            }

            if ($hasSellerVatId || $hasBuyerVatId) {
                throw new \InvalidArgumentException('An invoice with the VAT category "O" must not contain the VAT ID of the seller or the buyer.');
            }

            return;
        }

        // BR-S-02, BR-Z-02, BR-E-02, BR-AE-02, BR-IC-02, BR-G-02 ...
        if (!$hasSellerVatId) {
            throw new \InvalidArgumentException(\sprintf('The VAT ID of the seller is required for the VAT category "%s".', implode('", "', array_keys($categories))));
        }

        foreach ([TaxCategory::REVERSE_CHARGE, TaxCategory::INTRA_COMMUNITY] as $category) {
            if (isset($categories[$category->value]) && !$hasBuyerVatId) {
                throw new \InvalidArgumentException(\sprintf('The VAT ID of the buyer is required for the VAT category "%s".', $category->value));
            }
        }
    }

    private function appendContext(\DOMElement $rsm): void
    {
        $context = $this->add($rsm, 'rsm:ExchangedDocumentContext');
        $guideline = $this->add($context, 'ram:GuidelineSpecifiedDocumentContextParameter');

        $this->add($guideline, 'ram:ID', self::GUIDELINE_ID);
    }

    private function appendHeader(\DOMElement $rsm, Invoice $invoice): void
    {
        $exchanged = $this->add($rsm, 'rsm:ExchangedDocument');

        $this->add($exchanged, 'ram:ID', $invoice->number);
        $this->add($exchanged, 'ram:TypeCode', '380'); // 380 = Commercial invoice

        $this->addDate($this->add($exchanged, 'ram:IssueDateTime'), $invoice->issueDate);
    }

    private function appendTradeTransaction(\DOMElement $rsm, Invoice $invoice): void
    {
        $sctt = $this->add($rsm, 'rsm:SupplyChainTradeTransaction');

        // The order of the elements is defined by the XML schema
        foreach ($invoice->getLines() as $index => $line) {
            $this->appendLine($sctt, $line, $index + 1);
        }

        $this->appendHeaderTradeAgreement($sctt, $invoice);
        $this->appendHeaderTradeDelivery($sctt, $invoice);
        $this->appendHeaderTradeSettlement($sctt, $invoice);
    }

    private function appendLine(\DOMElement $parent, InvoiceLine $line, int $lineNumber): void
    {
        $item = $this->add($parent, 'ram:IncludedSupplyChainTradeLineItem');

        $document = $this->add($item, 'ram:AssociatedDocumentLineDocument');
        $this->add($document, 'ram:LineID', (string) $lineNumber);

        $product = $this->add($item, 'ram:SpecifiedTradeProduct');
        $this->add($product, 'ram:Name', $line->name);

        $agreement = $this->add($item, 'ram:SpecifiedLineTradeAgreement');
        $price = $this->add($agreement, 'ram:NetPriceProductTradePrice');
        $this->add($price, 'ram:ChargeAmount', $this->formatNumber($line->priceNet));

        $delivery = $this->add($item, 'ram:SpecifiedLineTradeDelivery');
        $this->add($delivery, 'ram:BilledQuantity', $this->formatNumber($line->quantity), ['unitCode' => $line->unitCode->value]);

        $settlement = $this->add($item, 'ram:SpecifiedLineTradeSettlement');

        $tax = $this->add($settlement, 'ram:ApplicableTradeTax');
        $this->add($tax, 'ram:TypeCode', 'VAT');
        $this->add($tax, 'ram:CategoryCode', $line->taxCategory->value);

        // BR-O-05: A line that is not subject to VAT must not contain a VAT rate
        if (TaxCategory::OUTSIDE_SCOPE !== $line->taxCategory) {
            $this->add($tax, 'ram:RateApplicablePercent', $this->formatAmount($line->taxRate));
        }

        $sum = $this->add($settlement, 'ram:SpecifiedTradeSettlementLineMonetarySummation');
        $this->add($sum, 'ram:LineTotalAmount', $this->formatAmount($line->getLineNetTotal()));
    }

    private function appendHeaderTradeAgreement(\DOMElement $sctt, Invoice $invoice): void
    {
        $agreement = $this->add($sctt, 'ram:ApplicableHeaderTradeAgreement');

        if (null !== $invoice->buyerReference && '' !== trim($invoice->buyerReference)) {
            $this->add($agreement, 'ram:BuyerReference', trim($invoice->buyerReference));
        }

        $this->appendParty($agreement, 'ram:SellerTradeParty', $invoice->seller);
        $this->appendParty($agreement, 'ram:BuyerTradeParty', $invoice->buyer);
    }

    private function appendParty(\DOMElement $parent, string $tag, Party $party): void
    {
        $node = $this->add($parent, $tag);

        $this->add($node, 'ram:Name', $party->name);

        $address = $this->add($node, 'ram:PostalTradeAddress');
        $this->add($address, 'ram:PostcodeCode', $party->zip);
        $this->add($address, 'ram:LineOne', $party->street);
        $this->add($address, 'ram:CityName', $party->city);
        $this->add($address, 'ram:CountryID', $party->countryCode);

        // Add the electronic address (email), if available
        if (null !== $party->email && '' !== $party->email) {
            $communication = $this->add($node, 'ram:URIUniversalCommunication');
            $this->add($communication, 'ram:URIID', $party->email, ['schemeID' => 'EM']); // EM = Email
        }

        // Add the VAT-ID, if available
        if (null !== $party->vatId && '' !== $party->vatId) {
            $registration = $this->add($node, 'ram:SpecifiedTaxRegistration');
            $this->add($registration, 'ram:ID', $party->vatId, ['schemeID' => 'VA']); // VA = VAT Registration
        }
    }

    private function appendHeaderTradeDelivery(\DOMElement $sctt, Invoice $invoice): void
    {
        // The element is mandatory, even if it is empty
        $delivery = $this->add($sctt, 'ram:ApplicableHeaderTradeDelivery');

        if ($invoice->deliveryDate instanceof \DateTimeInterface) {
            $event = $this->add($delivery, 'ram:ActualDeliverySupplyChainEvent');
            $this->addDate($this->add($event, 'ram:OccurrenceDateTime'), $invoice->deliveryDate);
        }
    }

    private function appendHeaderTradeSettlement(\DOMElement $sctt, Invoice $invoice): void
    {
        $totals = $invoice->calculateTotals();

        $settlement = $this->add($sctt, 'ram:ApplicableHeaderTradeSettlement');

        $this->add($settlement, 'ram:InvoiceCurrencyCode', $invoice->currencyCode);

        $this->appendPaymentMeans($settlement, $invoice);
        $this->appendHeaderTax($settlement, $totals);
        $this->appendPaymentTerms($settlement, $invoice);
        $this->appendHeaderTotals($settlement, $invoice, $totals);
    }

    private function appendPaymentMeans(\DOMElement $settlement, Invoice $invoice): void
    {
        $paymentInfo = $invoice->paymentInfo;

        $means = $this->add($settlement, 'ram:SpecifiedTradeSettlementPaymentMeans');
        $this->add($means, 'ram:TypeCode', $paymentInfo->meansCode->value);

        if ('' !== trim($paymentInfo->method)) {
            $this->add($means, 'ram:Information', trim($paymentInfo->method));
        }

        if (null !== $paymentInfo->iban) {
            $account = $this->add($means, 'ram:PayeePartyCreditorFinancialAccount');
            $this->add($account, 'ram:IBANID', $paymentInfo->iban);

            if (null !== $paymentInfo->accountName && '' !== trim($paymentInfo->accountName)) {
                $this->add($account, 'ram:AccountName', trim($paymentInfo->accountName));
            }
        }
    }

    /**
     * VAT breakdown: one block per VAT category and VAT rate.
     */
    private function appendHeaderTax(\DOMElement $settlement, Totals $totals): void
    {
        foreach ($totals->taxBreakdowns as $breakdown) {
            $tax = $this->add($settlement, 'ram:ApplicableTradeTax');

            $this->add($tax, 'ram:CalculatedAmount', $this->formatAmount($breakdown->taxAmount));
            $this->add($tax, 'ram:TypeCode', 'VAT');

            if (null !== $breakdown->exemptionReason) {
                $this->add($tax, 'ram:ExemptionReason', $breakdown->exemptionReason);
            }

            $this->add($tax, 'ram:BasisAmount', $this->formatAmount($breakdown->basisAmount));
            $this->add($tax, 'ram:CategoryCode', $breakdown->taxCategory->value);

            // BR-O-05: No VAT rate if the invoice is not subject to VAT
            if (TaxCategory::OUTSIDE_SCOPE !== $breakdown->taxCategory) {
                $this->add($tax, 'ram:RateApplicablePercent', $this->formatAmount($breakdown->taxRate));
            }
        }
    }

    private function appendPaymentTerms(\DOMElement $settlement, Invoice $invoice): void
    {
        $terms = $this->add($settlement, 'ram:SpecifiedTradePaymentTerms');

        if ($invoice->isPaid()) {
            // Invoice is paid → do NOT show the due date
            $this->add($terms, 'ram:Description', $this->translator->trans('payment_terms.specified_trade_payment_terms.already_paid_via', ['%method%' => $invoice->getPaymentMethod()], 'mc_zugferd'));

            return;
        }

        // Invoice is NOT paid → show the due date
        $this->add($terms, 'ram:Description', $this->translator->trans('payment_terms.specified_trade_payment_terms.payable_until_due_date', [], 'mc_zugferd'));

        if ($invoice->dueDate instanceof \DateTimeInterface) {
            $this->addDate($this->add($terms, 'ram:DueDateDateTime'), $invoice->dueDate);
        }
    }

    private function appendHeaderTotals(\DOMElement $settlement, Invoice $invoice, Totals $totals): void
    {
        $sum = $this->add($settlement, 'ram:SpecifiedTradeSettlementHeaderMonetarySummation');

        $this->add($sum, 'ram:LineTotalAmount', $this->formatAmount($totals->lineTotal));
        $this->add($sum, 'ram:TaxBasisTotalAmount', $this->formatAmount($totals->lineTotal));

        // The currency is only allowed on the total VAT amount
        $this->add($sum, 'ram:TaxTotalAmount', $this->formatAmount($totals->taxTotal), ['currencyID' => $invoice->currencyCode]);
        $this->add($sum, 'ram:GrandTotalAmount', $this->formatAmount($totals->grandTotal));

        // BR-CO-16: Amount due = Total with VAT - Paid amount
        $prepaid = $invoice->isPaid() ? $totals->grandTotal : 0.0;

        if ($invoice->isPaid()) {
            $this->add($sum, 'ram:TotalPrepaidAmount', $this->formatAmount($prepaid));
        }

        $this->add($sum, 'ram:DuePayableAmount', $this->formatAmount($totals->grandTotal - $prepaid));
    }

    /**
     * Appends a child element. The text is added as a text node, so that
     * special characters like "&" and "<" are escaped.
     *
     * @param array<string, string> $attributes
     */
    private function add(\DOMElement $parent, string $tag, string|null $text = null, array $attributes = []): \DOMElement
    {
        $element = $parent->ownerDocument->createElement($tag);

        if (null !== $text) {
            $element->appendChild($parent->ownerDocument->createTextNode($text));
        }

        foreach ($attributes as $name => $value) {
            $element->setAttribute($name, $value);
        }

        $parent->appendChild($element);

        return $element;
    }

    private function addDate(\DOMElement $parent, \DateTimeInterface $date): void
    {
        // 102 = CCYYMMDD
        $this->add($parent, 'udt:DateTimeString', $date->format('Ymd'), ['format' => '102']);
    }

    /**
     * Monetary amounts and percentages: two decimals.
     */
    private function formatAmount(float $value): string
    {
        return number_format(round($value, 2), 2, '.', '');
    }

    /**
     * Unit prices and quantities: two to four decimals.
     */
    private function formatNumber(float $value): string
    {
        $formatted = rtrim(number_format(round($value, 4), 4, '.', ''), '0');
        [$integer, $decimals] = explode('.', $formatted);

        return $integer.'.'.str_pad($decimals, 2, '0');
    }
}
