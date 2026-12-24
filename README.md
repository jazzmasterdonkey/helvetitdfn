# HelvetiTDFN

Dolibarr module for companies that use the **Swiss net tax rate method** (*Saldosteuersatz*, *taux de la dette fiscale nette*, TDFN).
It counts sales and expenses **VAT included**, without separate VAT, with **simple** or **double entry** accounting. It works on its own. No change to Dolibarr core files. Licence GPL-3.0-or-later.

*Français : [README-fr_FR.md](README-fr_FR.md)*

## Double entry accounting
Dolibarr accounting always splits VAT, as needed for the effective method. With the net tax rate method, input tax is not recovered and tax due is a percentage of turnover, so these lines are not wanted.

Sale of 1,000.00 at 8.1 % (fictitious figures):

| Account | Dolibarr | With the module |
| --- | --- | --- |
| Customers (debit) | 1,081.00 | 1,081.00 |
| Sales (credit) | 1,000.00 | 1,081.00 |
| VAT due (credit) | 81.00 | no line |

The same applies to customer and supplier credit notes, supplier invoices, expense reports, discounts (invoices classified paid with a discount) and down payments.
The preview of each journal, the transfer into the ledger and the CSV export show the same entries. Invoices, their PDF and entries already transferred are never changed.

## Simple accounting
This module of Dolibarr has no entries and no ledger, so there is nothing to group: HelvetiTDFN acts on the reports.

In the income and expense reports, by year and by group, the analysis of **recorded documents** counts sales, purchases and expense reports VAT included, then deducts the VAT payments (date of end of period). The analysis of **payments** is already VAT included in Dolibarr and does not change.

## What it does not do
**It does not calculate the tax due** and does not prepare the VAT return. Use another tool for that, then record the tax due for each period, or its payment with simple accounting.

## Installation
1. Copy the folder `helvetitdfn` into `htdocs/custom/` (or deploy `module_helvetitdfn-x.y.z.zip`).
2. Enable the module, then open its setup, with double entry **before the next transfer into accounting**.
3. Set the start date, preferably the first day of a fiscal year, and save.

### Settings
- **Start date**: documents dated before this day keep the standard entries, or stay without VAT in the reports. A discount follows the date of its invoice, a down payment used later follows the date of the down payment. Empty: no limit.
- **Sales, purchases, expense reports, discounts**: each one can be disabled. Discounts only concern double entry.
- Optional: create the constant `HELVETITDFN_FAMILY` (example: `Swiss Corner`) to show the module in a section of your own in the list of modules.

When a period includes the start date, the purchases and expense reports journals only use documents before that date and show a message. Transfer them, then choose a period that begins on the start date.

To go back to the effective method, transfer everything that belongs to the net tax rate period, then disable the module.

## Compatibility
- Dolibarr 21 or later, PHP 7.4 or later. Dolibarr records discounts since version 23 only.
- Tested with Dolibarr **21.0.4, 22.0.5, 23.0.4, 24.0.5 and 25.0.0-beta**, PHP 8.3 and MariaDB: `tests/` uses the real journal and report pages, with fictitious documents. Other versions of PHP are not tested.
- In Dolibarr, an invoice with several VAT rates that is closed with a discount is refused as a duplicate and the discount is not transferred. This does not happen with this module.

## Limits
> **Pre-release:** only tested with fictitious documents, not yet on real accounts.
>
> **Warning:** provided as is, without warranty. Try it on a copy of your data and have the first entries checked by your accountant.

- A credit note follows its own date, not the date of the original invoice.
- The view "already in the ledger" of a journal is recalculated by Dolibarr with the current settings. Without a start date, old documents appear VAT included there, but the ledger itself is not changed.
- Simple accounting: the reports of Dolibarr do not deduct discounts. The *Sales journal* and *Purchase journal* pages and the result by project keep VAT separate, because Dolibarr has no suitable extension point there.
- Situation invoices, retained warranty and multicurrency are not tested.
- Acquisition tax on services from abroad is not handled.

## Development
```
php tests/seed.php /path/to/htdocs                          # fills an EMPTY test database
php tests/journals.php http://127.0.0.1:8080 /path/to/htdocs # EMPTIES the ledger, then checks the entries
php tests/reports.php http://127.0.0.1:8080 /path/to/htdocs  # simple accounting; DROPS the tables of the ledger
./build.sh                                                  # builds module_helvetitdfn-<version>.zip
```

## Author
[jazzmasterdonkey](https://github.com/jazzmasterdonkey)

## Licence
GPL-3.0-or-later, see [LICENSE](LICENSE).
