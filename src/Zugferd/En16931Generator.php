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

readonly class En16931Generator
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function generate(Invoice $invoice): string
    {
        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        $rsm = $xml->createElement('rsm:CrossIndustryInvoice');
        $rsm->setAttribute('xmlns:rsm', 'urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100');
        $rsm->setAttribute('xmlns:ram', 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100');
        $rsm->setAttribute('xmlns:udt', 'urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100');
        $xml->appendChild($rsm);

        $this->appendContext($xml, $rsm);
        $this->appendHeader($xml, $rsm, $invoice);
        $this->appendTradeTransaction($xml, $rsm, $invoice);

        return $xml->saveXML();
    }

    private function appendContext(\DOMDocument $xml, \DOMElement $rsm): void
    {
        $context = $xml->createElement('rsm:ExchangedDocumentContext');
        $rsm->appendChild($context);

        $guideline = $xml->createElement('ram:GuidelineSpecifiedDocumentContextParameter');
        $context->appendChild($guideline);

        $guideline->appendChild(
            $xml->createElement('ram:ID', 'urn:factur-x.eu:1p0:en16931:comfort'),
        );
    }

    private function appendHeader(\DOMDocument $xml, \DOMElement $rsm, Invoice $invoice): void
    {
        $exchanged = $xml->createElement('rsm:ExchangedDocument');
        $rsm->appendChild($exchanged);

        $exchanged->appendChild($xml->createElement('ram:ID', $invoice->number));
        $exchanged->appendChild($xml->createElement('ram:TypeCode', '380'));

        $issueDate = $xml->createElement('ram:IssueDateTime');
        $exchanged->appendChild($issueDate);

        $dateString = $xml->createElement('udt:DateTimeString', $invoice->issueDate->format('Ymd'));
        $dateString->setAttribute('format', '102');
        $issueDate->appendChild($dateString);
    }

    private function appendTradeTransaction(\DOMDocument $xml, \DOMElement $rsm, Invoice $invoice): void
    {
        $sctt = $xml->createElement('rsm:SupplyChainTradeTransaction');
        $rsm->appendChild($sctt);

        $this->appendHeaderTradeAgreement($xml, $sctt, $invoice);
        $this->appendHeaderTradeSettlement($xml, $sctt, $invoice);

        foreach ($invoice->getLines() as $line) {
            $this->appendLine($xml, $sctt, $line, $invoice);
        }
    }

    private function appendHeaderTradeAgreement(\DOMDocument $xml, \DOMElement $sctt, Invoice $invoice): void
    {
        $agreement = $xml->createElement('ram:ApplicableHeaderTradeAgreement');
        $sctt->appendChild($agreement);

        $this->appendParty($xml, $agreement, 'ram:SellerTradeParty', $invoice->seller);
        $this->appendParty($xml, $agreement, 'ram:BuyerTradeParty', $invoice->buyer);
    }

    private function appendHeaderTradeSettlement(\DOMDocument $xml, \DOMElement $sctt, Invoice $invoice): void
    {
        $settlement = $xml->createElement('ram:ApplicableHeaderTradeSettlement');
        $sctt->appendChild($settlement);

        $settlement->appendChild($xml->createElement('ram:InvoiceCurrencyCode', $invoice->currencyCode));

        // Add the PaymentTerms
        $this->appendPaymentTerms($xml, $settlement, $invoice);

        // Add the PaymentMeans only, fi the invoice is NOT paid
        if ($invoice->isPaid()) {
            $this->appendPaymentMeans($xml, $settlement, $invoice);
        }

        $this->appendHeaderTax($xml, $settlement, $invoice);
        $this->appendHeaderTotals($xml, $settlement, $invoice);
    }

    private function appendPaymentMeans(\DOMDocument $xml, \DOMElement $settlement, Invoice $invoice): void
    {
        $pm = $xml->createElement('ram:SpecifiedTradeSettlementPaymentMeans');
        $settlement->appendChild($pm);

        $pm->appendChild($xml->createElement('ram:TypeCode', '48'));
        $pm->appendChild($xml->createElement('ram:Information', $invoice->getPaymentMethod()));
    }

    private function appendPaymentTerms(\DOMDocument $xml, \DOMElement $settlement, Invoice $invoice): void
    {
        $pt = $xml->createElement('ram:SpecifiedTradePaymentTerms');
        $settlement->appendChild($pt);

        if ($invoice->isPaid()) {
            // Invoice is paid → do NOT show the due date
            $pt->appendChild(
                $xml->createElement('ram:Description', $this->translator->trans('payment_terms.specified_trade_payment_terms.already_paid_via', ['%method%' => $invoice->getPaymentMethod()], 'mc_zugferd')),
            );
        } else {
            // Invoice is NOT paid → show the due date
            $pt->appendChild($xml->createElement('ram:Description', $this->translator->trans('payment_terms.specified_trade_payment_terms.payable_until_due_date', [], 'mc_zugferd')));

            if ($invoice->dueDate instanceof \DateTimeInterface) {
                $due = $xml->createElement('ram:DueDateDateTime');
                $pt->appendChild($due);

                $dateString = $xml->createElement(
                    'udt:DateTimeString',
                    $invoice->dueDate->format('Ymd'),
                );
                $dateString->setAttribute('format', '102');
                $due->appendChild($dateString);
            }
        }
    }

    private function appendHeaderTax(\DOMDocument $xml, \DOMElement $settlement, Invoice $invoice): void
    {
        $totals = $invoice->calculateTotals();

        $tax = $xml->createElement('ram:ApplicableTradeTax');
        $settlement->appendChild($tax);

        $tax->appendChild($xml->createElement('ram:TypeCode', 'VAT'));
        $tax->appendChild($xml->createElement('ram:CategoryCode', 'S'));

        $firstLine = $invoice->getLines()[0];
        $tax->appendChild(
            $xml->createElement('ram:RateApplicablePercent', number_format($firstLine->taxRate, 2, '.', '')),
        );

        $basis = $xml->createElement('ram:TaxBasisAmount', number_format($totals->lineTotal, 2, '.', ''));
        $basis->setAttribute('currencyID', $invoice->currencyCode);
        $tax->appendChild($basis);

        $calc = $xml->createElement('ram:CalculatedAmount', number_format($totals->taxTotal, 2, '.', ''));
        $calc->setAttribute('currencyID', $invoice->currencyCode);
        $tax->appendChild($calc);
    }

    private function appendHeaderTotals(\DOMDocument $xml, \DOMElement $settlement, Invoice $invoice): void
    {
        $totals = $invoice->calculateTotals();

        $sum = $xml->createElement('ram:SpecifiedTradeSettlementHeaderMonetarySummation');
        $settlement->appendChild($sum);

        $this->appendAmount($xml, $sum, 'ram:LineTotalAmount', $totals->lineTotal, $invoice->currencyCode);
        $this->appendAmount($xml, $sum, 'ram:TaxBasisTotalAmount', $totals->lineTotal, $invoice->currencyCode);
        $this->appendAmount($xml, $sum, 'ram:TaxTotalAmount', $totals->taxTotal, $invoice->currencyCode);
        $this->appendAmount($xml, $sum, 'ram:GrandTotalAmount', $totals->grandTotal, $invoice->currencyCode);

        // Add the DuePayableAmount
        $due = $invoice->isPaid() ? 0.00 : $totals->grandTotal;
        $this->appendAmount($xml, $sum, 'ram:DuePayableAmount', $due, $invoice->currencyCode);
    }

    private function appendAmount(\DOMDocument $xml, \DOMElement $parent, string $tag, float $value, string $currency): void
    {
        $el = $xml->createElement($tag, number_format($value, 2, '.', ''));
        $el->setAttribute('currencyID', $currency);
        $parent->appendChild($el);
    }

    private function appendParty(\DOMDocument $xml, \DOMElement $parent, string $tag, Party $party): void
    {
        $node = $xml->createElement($tag);
        $parent->appendChild($node);

        $node->appendChild($xml->createElement('ram:Name', $party->name));

        $addr = $xml->createElement('ram:PostalTradeAddress');
        $node->appendChild($addr);

        $addr->appendChild($xml->createElement('ram:PostcodeCode', $party->zip));
        $addr->appendChild($xml->createElement('ram:LineOne', $party->street));
        $addr->appendChild($xml->createElement('ram:CityName', $party->city));
        $addr->appendChild($xml->createElement('ram:CountryID', $party->countryCode));

        // Add the email address, if available
        if ($party->email) {
            $contact = $xml->createElement('ram:DefinedTradeContact');
            $node->appendChild($contact);

            $email = $xml->createElement('ram:EmailURIUniversalCommunication');
            $contact->appendChild($email);

            $email->appendChild($xml->createElement('ram:URIID', $party->email));
        }

        // Add the VAT-ID, if available
        if ($party->vatId) {
            $taxReg = $xml->createElement('ram:SpecifiedTaxRegistration');
            $node->appendChild($taxReg);

            $id = $xml->createElement('ram:ID', $party->vatId);
            $id->setAttribute('schemeID', 'VA'); // VA = VAT Registration
            $taxReg->appendChild($id);
        }
    }

    private function appendLine(\DOMDocument $xml, \DOMElement $parent, InvoiceLine $line, Invoice $invoice): void
    {
        $item = $xml->createElement('ram:IncludedSupplyChainTradeLineItem');
        $parent->appendChild($item);

        $product = $xml->createElement('ram:SpecifiedTradeProduct');
        $item->appendChild($product);
        $product->appendChild($xml->createElement('ram:Name', $line->name));

        $agreement = $xml->createElement('ram:SpecifiedLineTradeAgreement');
        $item->appendChild($agreement);

        $price = $xml->createElement('ram:NetPriceProductTradePrice');
        $agreement->appendChild($price);

        $amount = $xml->createElement('ram:ChargeAmount', number_format($line->priceNet, 2, '.', ''));
        $amount->setAttribute('currencyID', $invoice->currencyCode);
        $price->appendChild($amount);

        $delivery = $xml->createElement('ram:SpecifiedLineTradeDelivery');
        $item->appendChild($delivery);

        $qty = $xml->createElement('ram:BilledQuantity', number_format($line->quantity, 2, '.', ''));
        $qty->setAttribute('unitCode', $line->unitCode->value);
        $delivery->appendChild($qty);

        $settlement = $xml->createElement('ram:SpecifiedLineTradeSettlement');
        $item->appendChild($settlement);

        $tax = $xml->createElement('ram:ApplicableTradeTax');
        $settlement->appendChild($tax);

        $tax->appendChild($xml->createElement('ram:TypeCode', 'VAT'));
        $tax->appendChild($xml->createElement('ram:CategoryCode', 'S'));
        $tax->appendChild(
            $xml->createElement('ram:RateApplicablePercent', number_format($line->taxRate, 2, '.', '')),
        );

        $sum = $xml->createElement('ram:SpecifiedTradeSettlementLineMonetarySummation');
        $settlement->appendChild($sum);

        $lineTotal = $line->getLineNetTotal();
        $amount = $xml->createElement('ram:LineTotalAmount', number_format($lineTotal, 2, '.', ''));
        $amount->setAttribute('currencyID', $invoice->currencyCode);
        $sum->appendChild($amount);
    }
}
