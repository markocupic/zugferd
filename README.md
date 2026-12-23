![Alt text](docs/logo.png?raw=true "logo")

# ZUGFeRD / Factur-X (EN 16931) invoice XML for Contao

This Contao bundle creates the XML of an electronic invoice: You describe the invoice with a few PHP objects
(seller, buyer, invoice lines, payment) and the bundle returns the XML in the format
**UN/CEFACT Cross Industry Invoice (CII)**, profile **EN 16931**. This is the XML that is embedded in a
ZUGFeRD / Factur-X PDF.

The bundle has no backend module, no frontend module and no database tables. It provides one service for developers:
`Markocupic\Zugferd\Zugferd\En16931Generator`.

## What the bundle does

- It generates the invoice XML for the profile EN 16931 (`urn:cen.eu:en16931:2017`).
- It calculates the totals: net amount per line, VAT per VAT category and VAT rate, total VAT and total amount.
- It supports several VAT rates in one invoice and the VAT categories of EN 16931 (standard rate, zero rate,
  exempt, reverse charge, intra-community supply, export, not subject to VAT).
- It supports paid and unpaid invoices, the due date, the delivery date, the payment means and the bank account (IBAN) of the seller.
- It checks the input and throws an `\InvalidArgumentException` if the invoice breaks a rule that it knows
  (for example: no invoice line, a missing VAT ID of the seller, a VAT rate that does not fit the VAT category).

## What the bundle does not do

- **It does not create the PDF.** The XML has to be embedded in a PDF/A-3 file by another library
  (for example [tecnickcom/tc-lib-pdf](https://github.com/tecnickcom/tc-lib-pdf) or [atgp/factur-x](https://github.com/atgp/factur-x)).
- It only supports invoices (document type 380), not credit notes.
- It does not support allowances and charges, prepayments of a part of the amount or several currencies.
- It does not support the other profiles (MINIMUM, BASIC WL, BASIC, EXTENDED) or the XRechnung CIUS.

## How the XML is tested

The tests validate the generated XML against the official XML schema of Factur-X (profile EN 16931).
The business rules of EN 16931 (Schematron) are **not** part of the test suite. Before you use the invoices in production,
check a generated invoice with a validator, for example [Mustang](https://www.mustangproject.org/) or the
[KoSIT validator](https://github.com/itplr-kosit/validator).

## Requirements

- PHP 8.3 or newer
- Contao 5.3 or newer

## Installation

```bash
composer require markocupic/zugferd
```

## Usage

```php
use Markocupic\Zugferd\Zugferd\En16931Generator;
use Markocupic\Zugferd\Zugferd\Invoice;
use Markocupic\Zugferd\Zugferd\InvoiceLine;
use Markocupic\Zugferd\Zugferd\Party;
use Markocupic\Zugferd\Zugferd\PaymentInfo;
use Markocupic\Zugferd\Zugferd\PaymentMeansCode;
use Markocupic\Zugferd\Zugferd\TaxCategory;
use Markocupic\Zugferd\Zugferd\UnitCode;

class MyInvoiceService
{
    public function __construct(
        private readonly En16931Generator $en16931Generator,
    ) {
    }

    public function generate(): string
    {
        $seller = new Party(
            name: 'Example Company',
            street: 'Example Street 1',
            zip: '6000',
            city: 'Luzern',
            countryCode: 'CH',
            email: 'info@example.com',
            vatId: 'CHE-123.456.789',
        );

        $buyer = new Party(
            name: 'John Doe',
            street: 'Customer Road 5',
            zip: '10115',
            city: 'Berlin',
            countryCode: 'DE',
            email: 'john@example.com',
        );

        $payment = new PaymentInfo(
            isPaid: true,
            method: 'PayPal',
            meansCode: PaymentMeansCode::ONLINE_PAYMENT_SERVICE,
        );

        $invoice = new Invoice(
            number: 'INV-2026-001',
            issueDate: new \DateTimeImmutable('2026-02-22'),
            seller: $seller,
            buyer: $buyer,
            currencyCode: 'EUR',
            paymentInfo: $payment,
        );

        $invoice->setDeliveryDate(new \DateTimeImmutable('2026-02-20'));

        $invoice->addLine(new InvoiceLine(
            name: 'Event Ticket',
            quantity: 2,
            unitCode: UnitCode::PIECE,
            priceNet: 100.00,
            taxRate: 19.0,
        ));

        // A reduced VAT rate uses the same category (standard) with another rate
        $invoice->addLine(new InvoiceLine(
            name: 'Book',
            quantity: 1,
            unitCode: UnitCode::PIECE,
            priceNet: 20.00,
            taxRate: 7.0,
            taxCategory: TaxCategory::STANDARD,
        ));

        return $this->en16931Generator->generate($invoice);
    }
}
```

### Unpaid invoice with bank transfer

```php
$payment = new PaymentInfo(
    isPaid: false,
    method: 'Bank transfer',
    meansCode: PaymentMeansCode::SEPA_CREDIT_TRANSFER,
    iban: 'CH93 0076 2011 6238 5295 7',
    accountName: 'Example Company',
);

$invoice = new Invoice('INV-2026-002', new \DateTimeImmutable(), $seller, $buyer, 'EUR', $payment);
$invoice->setDueDate(new \DateTimeImmutable('+30 days'));
```

### Totals

```php
$totals = $invoice->calculateTotals();

$totals->lineTotal;     // sum of the net amounts
$totals->taxTotal;      // total VAT
$totals->grandTotal;    // total amount with VAT
$totals->taxBreakdowns; // one entry per VAT category and VAT rate
```

## The classes

| Class              | Purpose                                                                     |
|--------------------|-----------------------------------------------------------------------------|
| `En16931Generator` | The service that turns an `Invoice` into XML                                |
| `Invoice`          | Number, dates, currency, seller, buyer, payment and the invoice lines       |
| `InvoiceLine`      | Name, quantity, unit, net unit price, VAT rate and VAT category             |
| `Party`            | Name, address, email and VAT ID of the seller or the buyer                  |
| `PaymentInfo`      | Paid or unpaid, payment method, payment means code, IBAN                    |
| `Totals`           | The calculated amounts and the VAT breakdown                                |
| `TaxCategory`      | VAT categories (enum)                                                       |
| `UnitCode`         | Units of measure, UN/ECE Recommendation 20 (enum)                           |
| `PaymentMeansCode` | Payment means, UNTDID 4461 (enum)                                           |

## VAT categories

| Case               | Code | VAT rate | Note                                                    |
|--------------------|------|----------|---------------------------------------------------------|
| `STANDARD`         | S    | > 0      | Also for reduced rates                                  |
| `ZERO`             | Z    | 0        |                                                         |
| `EXEMPT`           | E    | 0        | An exemption reason is added                            |
| `REVERSE_CHARGE`   | AE   | 0        | Requires the VAT ID of the buyer                        |
| `INTRA_COMMUNITY`  | K    | 0        | Requires the VAT ID of the buyer                        |
| `EXPORT`           | G    | 0        |                                                         |
| `OUTSIDE_SCOPE`    | O    | 0        | Seller and buyer must not have a VAT ID                 |
| `CANARY_ISLANDS`   | L    | ≥ 0      |                                                         |
| `CEUTA_MELILLA`    | M    | ≥ 0      |                                                         |

All categories except `OUTSIDE_SCOPE` require the VAT ID of the seller.
For the categories with an exemption reason you can pass your own text as `taxExemptionReason` to the `InvoiceLine`.

## Development

```bash
composer cs-fixer    # coding style
composer phpstan     # static analysis
composer unit-tests  # tests
```

## License

MIT License — see the LICENSE file for details.
