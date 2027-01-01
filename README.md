# HelvetiTDFN

**English** · [Français](README-fr_FR.md) · [Deutsch](README-de_DE.md) · [Italiano](README-it_IT.md)

Free module for [Dolibarr](https://www.dolibarr.org), for companies that use the **Swiss net tax rate method** (*Saldosteuersatz*, *taux de la dette fiscale nette* or TDFN, *aliquota saldo*).
It records sales and expenses **VAT included**, without separate VAT lines.

> ### ⚠️ Read before you install
> - **Test version.** The module has only been tested with fictitious documents, not yet on real accounts.
> - **Try it on a copy of your data first**, never directly on your live Dolibarr.
> - **You use it at your own risk.** The author gives no warranty and accepts no liability: see [Liability](#liability).

## Is it for you?

**Yes**, if your company uses the net tax rate method and you want accounts VAT included in Dolibarr.

**No**, if you use the **effective method**: your VAT accounts would be wrong. Do not enable this module.

## What the module changes

Dolibarr always splits VAT. With the net tax rate method, you do not recover input tax and the tax due is a percentage of turnover, so these separate lines are not needed.

### With "Accounting (double entry)"

Sale of 1,000.00 excluding VAT at 8.1 % (fictitious example):

| Account | Dolibarr alone | With HelvetiTDFN |
| --- | ---: | ---: |
| Customers (debit) | 1,081.00 | 1,081.00 |
| Sales (credit) | 1,000.00 | **1,081.00** |
| VAT due (credit) | 81.00 | no line |

Purchase of 500.00 excluding VAT at 8.1 % (fictitious example):

| Account | Dolibarr alone | With HelvetiTDFN |
| --- | ---: | ---: |
| Purchases (debit) | 500.00 | **540.50** |
| Input tax (debit) | 40.50 | no line |
| Suppliers (credit) | 540.50 | 540.50 |

The same applies to credit notes, expense reports, down payments and discounts.

### With "Accounting (simplified)"

There are no entries in this mode, so the module acts on the *Income / Expense* report. The analysis of **recorded documents** counts sales and expenses VAT included, then deducts the VAT payments recorded. The analysis of **payments** is already VAT included in Dolibarr and does not change.

### What never changes

Your invoices, their PDF and entries already transferred into accounting. No file of Dolibarr is modified.

## What the module does not do

- It **does not calculate the tax due** and does not prepare the VAT return.
- It does not record the tax due: enter it yourself for each period.
- It does not handle acquisition tax (services from abroad).

## Installation

1. **Back up** your database and your documents.
2. Download `module_helvetitdfn-x.y.z.zip` and deploy it from the list of modules of Dolibarr, in the tab for external modules. You can also copy the folder `helvetitdfn` into `htdocs/custom/`.
3. Enable **HelvetiTDFN**.
4. Open its setup and set the **start date**, preferably the first day of a fiscal year. Do it **before the next transfer into accounting**.
5. Save.

> Without a start date, **all** documents not transferred yet are recorded VAT included, even old ones.

Updates: the check for updates in the list of modules of Dolibarr announces new versions (since 1.2.1). It only reads the version number on GitHub and sends no data of yours. To update, deploy the new ZIP file the same way.

## Check the first transfer

1. Open the preview of the sales journal and of the purchases journal, without transferring.
2. Check that there is no VAT line left and that the sale or the expense shows the amount including VAT.
3. Check that total debit equals total credit.
4. Transfer a short period, then compare the balances of customers and suppliers with your open invoices.

If a figure is wrong, do not transfer and disable the module.

## Settings

| Setting | Effect |
| --- | --- |
| Start date | Documents dated before this day are handled as in Dolibarr alone. |
| Sales, Purchases, Expense reports | Each kind of document can be disabled. |
| Discounts | Double entry only. |

- A discount or a loss on a bad customer follows the date of its invoice. A credit note follows its own date. A down payment used later follows the date of the down payment.
- When a period includes the start date, the purchases and expense reports journals only use the earlier documents and show a message. Transfer them, then choose a period that begins on the start date.
- Optional: the constant `HELVETITDFN_FAMILY` shows the module in a section of your choice.

## Going back

Disable the module: the next transfers are those of Dolibarr alone again. Entries already transferred stay VAT included. To redo them, delete them from the ledger and transfer again, or restore your backup.

## Known limits

- Dolibarr records discounts since version 23 only.
- Losses on bad customers: Dolibarr does not record them up to version 24. Enter them yourself, VAT included. If a later version of Dolibarr records them, the module includes the VAT in the loss when *Sales* is enabled.
- Simple accounting: discounts are not deducted in the reports. The *Sales Journal*, the *Purchases Journal* and the result by project still show VAT separately.
- The view "already transferred" of a journal is recalculated with the current settings. The ledger itself does not change.
- Not tested: situation invoices, retained warranty, multicurrency.

## Compatibility

Dolibarr 21 or later, PHP 7.4 or later. Tested with Dolibarr 21.0.4, 22.0.5, 23.0.4, 24.0.5 and 25.0.0-beta, with PHP 8.3 and MariaDB.

## Feedback

Report a problem or an idea in the [GitHub issues](https://github.com/jazzmasterdonkey/helvetitdfn/issues). Give your versions of Dolibarr and PHP, the kind of accounting, the entry you got and the entry you expected.
**Never publish real data**: replace names and amounts.

## Liability

This module is free software, provided free of charge and **as is, without any warranty**, express or implied, including accuracy, compliance with tax or accounting rules, or fitness for a particular purpose.

**To the fullest extent permitted by law, the author and the contributors accept no liability** for any direct or indirect damage related to the use of the module or the inability to use it. This includes wrong entries, incorrect VAT returns, additional tax, interest on arrears, fines, loss of data and financial loss.

- You remain **solely responsible** for your accounts, your VAT returns, your backups and the checking of results.
- This module and its documentation are **not** tax, accounting or legal advice. If in doubt, ask a specialist or the FTA.
- The author does not undertake to provide support, corrections or updates.
- This project is independent. It is neither approved nor supported by the Swiss Federal Tax Administration (FTA) or by the Dolibarr association.

Sections 15 and 16 of the [GPL v3 licence](LICENSE) apply. If you do not accept these conditions, do not use this module.

## Development

For test installations only: these scripts delete data.

```
php tests/seed.php /path/to/htdocs                          # fills an EMPTY test database
php tests/journals.php http://127.0.0.1:8080 /path/to/htdocs # EMPTIES the ledger, then checks the entries
php tests/reports.php http://127.0.0.1:8080 /path/to/htdocs  # simple accounting; DROPS the tables of the ledger
./build.sh                                                  # builds module_helvetitdfn-<version>.zip
```

## Licence and author

GPL-3.0-or-later, see [LICENSE](LICENSE). Author: [jazzmasterdonkey](https://github.com/jazzmasterdonkey).
