![Alt text](docs/logo.png?raw=true "logo")

# ZUGFeRD / EN16931 Invoice Generator for Contao

This repository provides a lightweight, standards‑compliant implementation for generating ZUGFeRD / Factur‑X (EN16931) electronic invoices within the Contao CMS ecosystem.
It is designed to integrate seamlessly with the Calendar Event Booking workflow and produce hybrid PDF invoices containing embedded XML metadata.
The goal of this project is to offer a clean, maintainable, and fully open‑source solution for generating compliant e‑invoices without relying on outdated or incomplete third‑party PHP libraries.

## Features

- ✔️ Generate EN16931‑compliant invoice XML
- ✔️ Supports ZUGFeRD / Factur‑X Comfort profile
- ✔️ Clean domain model (Invoice, InvoiceLine, Party, PaymentInfo)
- ✔️ Correct handling of:
- VAT categories (via Enum)
- Unit codes (UN/ECE Recommendation 20, via Enum)
- Payment terms & due dates
- Paid/unpaid invoices
- Seller & buyer VAT IDs
- Seller & buyer email addresses
- ✔️ XML output ready for embedding into PDF/A‑3
- ✔️ Compatible with ELSTER, DATEV, BMD, Abacus, Sage, and other ERP systems
- ✔️ Fully open‑source and extensible

## Why this project exists

Most PHP libraries for ZUGFeRD/Factur‑X are:

- outdated
- incomplete
- not EN16931‑compliant
- or too tightly coupled to specific frameworks
  This project takes a different approach:
- a clean domain model
- a minimalistic, explicit XML generator
- no magic, no hidden transformations
- easy to debug, easy to extend
  If you want to understand exactly how your invoice XML is built, this project is for you.

## Installation

```
composer require markocupic/zugferd
```

## Usage Example

```php
use Markocupic\Zugferd\En16931Generator;

class MyApp{
    public function __construct(
        private readonly En16931Generator $en16931Generator
    ){
    }

    public function generate(){
        $seller = new Party(
            name: 'Example Company',
            street: 'Example Street 1',
            zip: '6000',
            city: 'Luzern',
            countryCode: 'CH',
            vatId: 'CHE-123.456.789',
            email: 'info@example.com'
        );

        $buyer = new Party(
            name: 'John Doe',
            street: 'Customer Road 5',
            zip: '8000',
            city: 'Zürich',
            countryCode: 'CH',
            email: 'john@example.com'
        );

        $payment = new PaymentInfo(
            isPaid: false,
            method: 'PayPal'
        );

        $invoice = new Invoice(
            number: 'INV-2026-001',
            issueDate: new \DateTimeImmutable('2026-02-22'),
            seller: $seller,
            buyer: $buyer,
            currencyCode: 'EUR',
            paymentInfo: $payment
        );

        $invoice->setDueDate(new \DateTimeImmutable('2026-03-01'));

        $invoice->addLine(
            new InvoiceLine(
                name: 'Event Ticket',
                quantity: 1,
                unitCode: UnitCode::PIECE,
                priceNet: 44.00,
                taxRate: 10.0,
                taxCategory: TaxCategory::STANDARD
            )
        );

        $xml = $this->en16931Generator->generate($invoice);

        // $xml is now a valid XML string
    }
}
```

## Output

The generator produces a fully valid EN16931 XML document, ready to be embedded into a PDF/A‑3 file to create a hybrid ZUGFeRD/Factur‑X invoice.
The XML is compatible with:

- ELSTER E‑Rechnung
- ZUGFeRD Validator
- Factur‑X Validator
- DATEV
- BMD
- Abacus
- Sage
- and other ERP systems

## Roadmap

- PDF/A‑3 embedding helper
- Support for multiple VAT categories per invoice
- Support for additional ZUGFeRD profiles
- Contao backend UI for invoice configuration
- Automated test suite (PHPUnit)
- More unit codes and tax categories

## Contributing

Contributions are welcome!
Feel free to open issues, submit pull requests, or discuss ideas.

## License

MIT License — see the LICENSE file for details.
