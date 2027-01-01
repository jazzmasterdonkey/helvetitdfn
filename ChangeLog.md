# Changelog

## 1.2.1
- Dolibarr can announce new versions: use "check for updates" in the list of modules. This version must still be installed by hand.

## 1.2.0
- Fix: discounts are merged and VAT included again with the development version of Dolibarr 25, which adds the VAT rate to the label of the third party line.
- Losses on bad customers: recorded VAT included, like the sale, as soon as Dolibarr records them itself (change proposed to Dolibarr, not in version 24). Nothing changes with the current versions.

## 1.1.2
- Code checked against the technical rules of Dolibarr (coding standard and static analysis). Same results as 1.1.1.
- Faster transfer of discounts and down payments: one database query for all invoices instead of one per invoice.

## 1.1.1
- README rewritten in English, French, German and Italian, with a clear limitation of liability.
- Italian translation. The setup page reminds that this is a test version without warranty.

## 1.1.0
- The module is now called HelvetiTDFN (folder `helvetitdfn`). Settings of the trial version 1.0.0 are not copied: disable and remove it first.
- Works with simple accounting too: the accrual income and expense reports count VAT included and deduct the VAT payments. Double entry accounting is no longer required.

## 1.0.0
- First release: ledger entries VAT included for sales, purchases, expense reports, discounts, credit notes and down payments.
- Start date and one switch for each kind of document. Languages: French, English, German.
