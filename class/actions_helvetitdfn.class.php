<?php
/* Copyright (C) 2026 jazzmasterdonkey (https://github.com/jazzmasterdonkey)
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

/**
 * \file       class/actions_helvetitdfn.class.php
 * \brief      Hooks of HelvetiTDFN: ledger entries and reports VAT included
 */

require_once __DIR__.'/../lib/helvetitdfn.lib.php';

/**
 * Hooks of module HelvetiTDFN
 *
 * Nothing is written by this class. With double entry accounting, it changes the data that the accountancy journals of
 * Dolibarr have prepared, then Dolibarr shows, checks and records them as usual. With simple accounting, there are no
 * entries: it changes the amounts of the accrual reports.
 */
class ActionsHelvetiTDFN
{
	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var string Error
	 */
	public $error = '';

	/**
	 * @var string[] Errors
	 */
	public $errors = array();

	/**
	 * @var mixed[] Hook results
	 */
	public $results = array();

	/**
	 * @var ?string String displayed or added by executeHooks()
	 */
	public $resprints;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Sales journals: move the VAT of the line that was just read into its sales account.
	 *
	 * The VAT arrays of the invoice are emptied after each line, so what they contain is always the VAT of the current
	 * line, with the corrections made by Dolibarr (situation invoices, non recoverable VAT).
	 *
	 * @param  array<string,mixed> $parameters  Hook parameters (arrays of the journal, by reference)
	 * @param  ?CommonObject       $object      Not used
	 * @param  string              $action      Current action
	 * @param  HookManager         $hookmanager Hook manager
	 * @return int                              0 = continue
	 */
	public function processingJournalData($parameters, &$object, &$action, $hookmanager)
	{
		if ($parameters['currentcontext'] !== 'sellsjournal' || !helvetitdfnIsEnabled('SALES')) {
			return 0;
		}

		$obj = $parameters['obj'];
		$id = $obj->rowid;
		if ($this->db->jdate($obj->df) < helvetitdfnGetDateStart() || empty($parameters['tabtva'][$id])) {
			return 0;
		}

		// Same account as the one chosen by the journal
		$account = $obj->compte;
		if (empty($account)) {
			$account = getDolGlobalString($obj->product_type == 0 ? 'ACCOUNTING_PRODUCT_SOLD_ACCOUNT' : 'ACCOUNTING_SERVICE_SOLD_ACCOUNT', 'NotDefined');
		}

		$parameters['tabht'][$id][$account] += array_sum($parameters['tabtva'][$id]);
		$parameters['tabtva'][$id] = array();

		return 0;
	}

	/**
	 * Sales journal: same thing for the reversal of down payments (option ACCOUNTING_MANAGE_CUSTOMER_DEPOSIT_IN_INVOICE).
	 *
	 * These arrays are not given to the hook, so they are read in the global scope of the page. Only the down payments
	 * recorded VAT included are moved: the others must be reversed on the account that received their VAT.
	 *
	 * @param  array<string,mixed> $parameters  Hook parameters
	 * @param  ?CommonObject       $object      Not used
	 * @param  string              $action      Current action
	 * @param  HookManager         $hookmanager Hook manager
	 * @return int                              0 = continue, -1 = error
	 */
	public function processedJournalData($parameters, &$object, &$action, $hookmanager)
	{
		global $tabCustomerDiscountHT, $tabCustomerDiscountVAT;

		if ($parameters['currentcontext'] !== 'sellsjournal' || !helvetitdfnIsEnabled('SALES') || empty($tabCustomerDiscountVAT)) {
			return 0;
		}

		// Same selection of down payments as in the journal
		$ids = $this->db->sanitize(implode(',', array_map('intval', array_keys($tabCustomerDiscountVAT))));
		$sql = "SELECT COALESCE(re.fk_facture, fd.fk_facture) as invoiceid, SUM(re.amount_tva) as total_tva";
		$sql .= " FROM ".$this->db->prefix()."societe_remise_except as re";
		$sql .= " INNER JOIN ".$this->db->prefix()."facture as fs ON fs.rowid = re.fk_facture_source";
		$sql .= " LEFT JOIN ".$this->db->prefix()."facturedet as fd ON fd.rowid = re.fk_facture_line";
		$sql .= " WHERE fs.type = 3 AND re.description LIKE '(DEPOSIT)%'";	// 3 = Facture::TYPE_DEPOSIT
		$sql .= " AND (re.fk_facture IN (".$ids.") OR fd.fk_facture IN (".$ids."))";
		if (helvetitdfnGetDateStart()) {
			$sql .= " AND fs.datef >= '".$this->db->idate(helvetitdfnGetDateStart())."'";
		}
		$sql .= " GROUP BY COALESCE(re.fk_facture, fd.fk_facture)";
		$resql = $this->db->query($sql);
		if (!$resql) {
			$this->error = $this->db->lasterror();
			return -1;
		}
		$deposits = array();
		while ($obj = $this->db->fetch_object($resql)) {
			$deposits[$obj->invoiceid] = (float) $obj->total_tva;
		}
		$this->db->free($resql);

		foreach ($tabCustomerDiscountVAT as $id => $amounts) {
			$vat = isset($deposits[$id]) ? $deposits[$id] : 0;
			$accountht = key($tabCustomerDiscountHT[$id]);
			$accountvat = key($amounts);
			$tabCustomerDiscountHT[$id][$accountht] -= $vat;
			$tabCustomerDiscountVAT[$id][$accountvat] = (float) price2num($amounts[$accountvat] + $vat, 'MT');
			if (!$tabCustomerDiscountVAT[$id][$accountvat]) {
				unset($tabCustomerDiscountVAT[$id]);
			}
		}

		return 0;
	}

	/**
	 * Purchases and expense reports journals: use the option of Dolibarr that keeps taxes with the lines.
	 *
	 * The option is enabled for the current page only and is not saved, so disabling this module is enough to go back to
	 * the standard behaviour. As it applies to the whole page, a period that begins before the start date is limited to
	 * the documents before that date.
	 *
	 * @param  array<string,mixed> $parameters  Hook parameters
	 * @param  ?CommonObject       $object      Not used
	 * @param  string              $action      Current action
	 * @param  HookManager         $hookmanager Hook manager
	 * @return int                              0 = continue
	 */
	public function printFieldListWhere($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $langs, $date_start, $date_end;

		$journals = array(
			'purchasesjournal' => array('PURCHASES', 'ACCOUNTING_PURCHASES_DO_NOT_DISPATCH_TAXES', 'f.datef'),
			'expensereportsjournal' => array('EXPENSEREPORTS', 'ACCOUNTING_EXPENSEREPORT_DO_NOT_DISPATCH_TAXES', 'er.date_debut'),
		);
		if (empty($journals[$parameters['currentcontext']])) {
			return 0;
		}
		list($kind, $constname, $datefield) = $journals[$parameters['currentcontext']];
		if (!helvetitdfnIsEnabled($kind)) {
			return 0;
		}

		$limit = helvetitdfnGetDateStart();
		if (!$limit || (!empty($date_start) && !empty($date_end) && $date_start >= $limit)) {
			$conf->global->$constname = '1';
			return 0;
		}

		if (empty($date_start) || empty($date_end) || $date_end >= $limit) {
			$langs->load('helvetitdfn@helvetitdfn');
			setEventMessages($langs->trans('HelvetiTDFNPeriodCut', dol_print_date($limit, 'day')), null, 'warnings');
			$this->resprints = " AND ".$datefield." < '".$this->db->idate($limit)."'";
		}

		return 0;
	}

	/**
	 * Miscellaneous journal: discounts (invoices closed with a discount) on two lines, VAT included.
	 *
	 * Dolibarr prepares one block of 2 or 3 lines (discount, VAT, third party) for each VAT rate. They are replaced by one
	 * block of 2 lines. The amount comes from the third party lines. It also avoids an error of Dolibarr when an invoice
	 * has several rates: the third party lines have the same label and the second one is refused as a duplicate.
	 * Losses on bad customers, if this version of Dolibarr records them, are also VAT included.
	 *
	 * @param  array<string,mixed> $parameters  Hook parameters ('data' by reference)
	 * @param  AccountingJournal   $object      Current journal
	 * @param  string              $action      Current action
	 * @param  HookManager         $hookmanager Hook manager
	 * @return int                              0 = standard code, 1 = replaced, -1 = error
	 */
	public function getData($parameters, &$object, &$action, $hookmanager)
	{
		if (!is_object($object) || (int) $object->nature !== 1 || !method_exists($object, 'getDiscountCustomer')) {
			return 0;
		}
		$discounts = !getDolGlobalInt('ACCOUNTING_DISABLE_TRANSFER_ON_DISCOUNTS');
		$mergediscounts = $discounts && helvetitdfnIsEnabled('DISCOUNTS');
		$baddebts = method_exists($object, 'getBadDebtCustomer') && !in_array(getDolGlobalString('ACCOUNTING_ACCOUNT_BAD_DEBT'), array('', '-1'));
		if (!$mergediscounts && !($baddebts && helvetitdfnIsEnabled('SALES'))) {
			return 0;
		}

		$type = $parameters['type'];
		$args = array($parameters['user'], $type, $parameters['date_start'], $parameters['date_end'], $parameters['in_bookkeeping']);

		// Same sources and same order as AccountingJournal::getData()
		$sources = array();
		if (isModEnabled('asset') && !getDolGlobalInt('ACCOUNTING_DISABLE_TRANSFER_ON_ASSETS')) {
			$sources[] = $object->getAssetData(...$args);
		}
		if (isModEnabled('invoice') && $discounts) {
			$tmp = $object->getDiscountCustomer(...$args);
			$sources[] = is_array($tmp) && $mergediscounts ? $this->mergeDiscounts($tmp, $type, 'facture', getDolGlobalString('ACCOUNTING_ACCOUNT_DISCOUNT_GRANTED')) : $tmp;
		}
		if (isModEnabled('supplier_invoice') && $discounts) {
			$tmp = $object->getDiscountSupplier(...$args);
			$sources[] = is_array($tmp) && $mergediscounts ? $this->mergeDiscounts($tmp, $type, 'facture_fourn', getDolGlobalString('ACCOUNTING_ACCOUNT_DISCOUNT_RECEIVED')) : $tmp;
		}
		if (isModEnabled('invoice') && $baddebts) {
			$sources[] = $this->getBadDebts($object, $args);
		}

		foreach ($sources as $source) {
			if (is_array($source)) {
				$parameters['data'] = array_merge($parameters['data'], $source);
			}
		}

		return 1;
	}

	/**
	 * Simple accounting, income and expense report by year: accrual amounts VAT included, minus the VAT payments.
	 *
	 * @param  array<string,mixed>         $parameters  Hook parameters ('mode')
	 * @param  array<array<string,float>>  $object      Income, income with VAT, expenses, expenses with VAT by month (references)
	 * @param  string                      $action      'balance' in this report
	 * @param  HookManager                 $hookmanager Hook manager
	 * @return int                                      0 = continue, -1 = error
	 */
	public function addReportInfo($parameters, &$object, &$action, $hookmanager)
	{
		global $date_start, $date_end;

		// The report by project calls the same hook, with totals: $action is then different
		if ($action !== 'balance' || !$this->isSimpleAccrualReport($parameters)) {
			return 0;
		}
		$vat = $this->getReportVat($date_start, $date_end);
		if ($vat === null) {
			return -1;
		}

		foreach ($vat as $kind => $months) {
			$index = $kind === 'SALES' ? 0 : 2;
			foreach ($months as $month => $amount) {
				if (!isset($object[$index][$month])) {
					$object[$index][$month] = 0;
				}
				$object[$index][$month] += $amount;
			}
		}

		return 0;
	}

	/**
	 * Simple accounting, income and expense report by group: same thing, with one line for each amount.
	 *
	 * The core already deducts VAT on invoices from the total with VAT, so both columns end with the same result.
	 *
	 * @param  array<string,mixed> $parameters  Hook parameters ('mode', 'date_start', 'date_end')
	 * @param  float[]             $object      Total without VAT, total with VAT (references)
	 * @param  string              $action      'balanceclient' in this report
	 * @param  HookManager         $hookmanager Hook manager
	 * @return int                              0 = continue, -1 = error
	 */
	public function addBalanceLine($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $total_ht_income, $total_ht_outcome, $total_ttc_income, $total_ttc_outcome;

		if ($action !== 'balanceclient' || !$this->isSimpleAccrualReport($parameters)) {
			return 0;
		}
		$vat = $this->getReportVat($parameters['date_start'], $parameters['date_end']);
		if ($vat === null) {
			return -1;
		}

		$langs->load('helvetitdfn@helvetitdfn');
		$out = '';
		foreach ($vat as $kind => $months) {
			$amount = array_sum($months);
			if (!$amount) {
				continue;
			}
			$signed = $kind === 'SALES' ? $amount : -$amount;
			// The report has already counted expense reports with VAT in the second column
			$signedttc = $kind === 'EXPENSEREPORTS' ? 0 : $signed;

			$object[0] += $signed;
			$object[1] += $signedttc;
			if ($kind === 'SALES') {
				$total_ht_income += $amount;
				$total_ttc_outcome -= $amount;	// cancels the VAT to pay counted by the report
			} else {
				$total_ht_outcome += $amount;
				if ($kind === 'PURCHASES') {
					$total_ttc_income -= $amount;	// cancels the VAT to collect counted by the report
				} elseif ($kind === 'TAX') {
					$total_ttc_outcome += $amount;
				}
			}

			$out .= '<tr class="oddeven"><td>&nbsp;</td>';
			$out .= '<td>'.$langs->trans('HelvetiTDFNReport'.$kind).'</td>';
			$out .= '<td class="right"><span class="amount">'.price(price2num($signed, 'MT')).'</span></td>';
			$out .= '<td class="right"><span class="amount">'.($signedttc ? price(price2num($signedttc, 'MT')) : '').'</span></td>';
			$out .= '</tr>';
		}
		if ($out) {
			$this->resprints = '<tr class="trforbreak"><td colspan="4">'.$langs->trans('HelvetiTDFNReportTitle').'</td></tr>'.$out;
		}

		return 0;
	}

	/**
	 * Is the current report an accrual report of the simple accounting module ?
	 *
	 * The cash report is already VAT included, and the double entry module has its own report, made from the ledger.
	 * An external user sees a single third party: the report is left as it is.
	 *
	 * @param  array<string,mixed> $parameters Hook parameters
	 * @return bool
	 */
	private function isSimpleAccrualReport($parameters)
	{
		global $user;

		return isModEnabled('comptabilite') && isset($parameters['mode']) && $parameters['mode'] === 'CREANCES-DETTES' && empty($user->socid);
	}

	/**
	 * Get the VAT to put back in the reports, by kind and month, and the VAT payments. Same documents as in the reports.
	 *
	 * @param  int|string $date_start Start of the report
	 * @param  int|string $date_end   End of the report
	 * @return ?array<string,array<string,float>> Kind => month (YYYY-MM) => amount, null if error
	 */
	private function getReportVat($date_start, $date_end)
	{
		$types = getDolGlobalString('FACTURE_DEPOSITS_ARE_JUST_PAYMENTS') ? '0,1,2,5' : '0,1,2,3,5';
		$supplierdeposits = getDolGlobalString('FACTURE_SUPPLIER_DEPOSITS_ARE_JUST_PAYMENTS') ? '0,1,2' : '0,1,2,3';

		// Kind => table, date, amount, element for the entity, filter
		$sources = array();
		if (isModEnabled('invoice') && helvetitdfnIsEnabled('SALES')) {
			$sources['SALES'] = array('facture', 'datef', 'total_tva', 'invoice', 't.fk_statut IN (1,2) AND t.type IN ('.$types.')');
		}
		if (isModEnabled('invoice') && helvetitdfnIsEnabled('PURCHASES')) {
			$sources['PURCHASES'] = array('facture_fourn', 'datef', 'total_tva', 'supplier_invoice', 't.fk_statut IN (1,2) AND t.type IN ('.$supplierdeposits.')');
		}
		if (isModEnabled('expensereport') && helvetitdfnIsEnabled('EXPENSEREPORTS')) {
			$sources['EXPENSEREPORTS'] = array('expensereport', 'date_valid', 'total_tva', 'expensereport', 't.fk_statut >= 5');
		}
		if (isModEnabled('tax') && helvetitdfnIsEnabled('SALES')) {
			$sources['TAX'] = array('tva', 'datev', 'amount', 'vat', '1 = 1');	// datev = end of the period that is paid
		}

		$res = array();
		foreach ($sources as $kind => $source) {
			list($table, $date, $amount, $element, $filter) = $source;
			$sql = "SELECT date_format(t.".$date.", '%Y-%m') as dm, SUM(t.".$amount.") as amount";
			$sql .= " FROM ".$this->db->prefix().$table." as t";
			$sql .= " WHERE ".$filter;
			$sql .= " AND t.entity IN (".getEntity($element).")";
			if (!empty($date_start) && !empty($date_end)) {
				$sql .= " AND t.".$date." >= '".$this->db->idate($date_start)."' AND t.".$date." <= '".$this->db->idate($date_end)."'";
			}
			if (helvetitdfnGetDateStart()) {
				$sql .= " AND t.".$date." >= '".$this->db->idate(helvetitdfnGetDateStart())."'";
			}
			$sql .= " GROUP BY dm";

			$resql = $this->db->query($sql);
			if (!$resql) {
				$this->error = $this->db->lasterror();
				return null;
			}
			$res[$kind] = array();
			while ($obj = $this->db->fetch_object($resql)) {
				$res[$kind][$obj->dm] = (float) $obj->amount;
			}
			$this->db->free($resql);
		}

		return $res;
	}

	/**
	 * Replace the blocks of each discount by one block of two lines
	 *
	 * @param  array<int,array<string,mixed>> $elements Discounts by invoice id, as prepared by Dolibarr
	 * @param  string                         $type     'view', 'bookkeeping' or 'csv'
	 * @param  string                         $table    Table of invoices, without prefix
	 * @param  string                         $account  Account of discounts
	 * @return array<int,array<string,mixed>>           Discounts
	 */
	private function mergeDiscounts($elements, $type, $table, $account)
	{
		global $langs;

		// Keys of account, label, debit and credit in a line
		$keys = array(
			'view' => array('account_accounting', 'label_operation', 'debit', 'credit'),
			'bookkeeping' => array('numero_compte', 'label_operation', 'debit', 'credit'),
			'csv' => array(2, 3, 4, 5),
		);
		if (empty($keys[$type]) || $account === '') {
			return $elements;
		}
		list($kaccount, $klabel, $kdebit, $kcredit) = $keys[$type];
		if ($type !== 'bookkeeping') {
			$account = length_accountg($account);
		}
		$ratepattern = '/ \(\d+\.\d{3}%\)$/';	// end of label of the discount and VAT lines
		$suffixpattern = $type === 'csv' ? $ratepattern : '/ - [^-]* \(\d+\.\d{3}%\)$/';	// there is also " - HT", except in CSV
		// Third party line: " - Customer", followed by the rate since Dolibarr 25
		$thirdpartypattern = '/ - '.preg_quote($langs->transnoentitiesnoconv($table === 'facture' ? 'Customer' : 'Supplier'), '/').'( \(\d+\.\d{3}%\))?$/';
		$limit = helvetitdfnGetDateStart();
		$dates = $limit ? $this->getInvoiceDates($table, array_keys($elements)) : array();

		foreach ($elements as $id => $element) {
			// A discount follows its invoice, even if it was granted after the start date
			if ($limit && (!isset($dates[$id]) || $dates[$id] < $limit)) {
				continue;
			}

			$discount = null;
			$thirdparty = null;
			$total = 0;
			foreach ($element['blocks'] as $lines) {
				$found = 0;
				foreach ($lines as $line) {
					if (preg_match($thirdpartypattern, $line[$klabel])) {
						$thirdparty = $thirdparty === null ? $line : $thirdparty;
						$total += (float) price2num($line[$kdebit]) + (float) price2num($line[$kcredit]);
						$found |= 1;
					} elseif ((string) $line[$kaccount] === (string) $account) {
						$discount = $discount === null ? $line : $discount;
						$found |= 2;
					}
				}
				if ($found !== 3) {
					continue 2;	// an account is missing: let Dolibarr handle it
				}
			}
			if ($discount === null || $thirdparty === null) {
				continue;
			}

			$total = (float) price2num($total, 'MT');
			$discount[$klabel] = preg_replace($suffixpattern, '', $discount[$klabel]);
			$thirdparty[$klabel] = preg_replace($ratepattern, '', $thirdparty[$klabel]);
			foreach (array(&$discount, &$thirdparty) as &$line) {
				$side = ((float) price2num($line[$kdebit])) ? $kdebit : $kcredit;
				$line[$side] = $type === 'bookkeeping' ? $total : price($total);
				if ($type === 'bookkeeping') {
					$line['montant'] = $total;
				}
			}
			unset($line);

			$isdebit = (bool) (float) price2num($discount[$kdebit]);
			$elements[$id]['blocks'] = array($isdebit ? array($discount, $thirdparty) : array($thirdparty, $discount));
		}

		return $elements;
	}

	/**
	 * Get the losses on bad customers, VAT included if the sale was recorded VAT included
	 *
	 * @param  AccountingJournal $object Current journal
	 * @param  array<int,mixed>  $args   Parameters of AccountingJournal::getBadDebtCustomer()
	 * @return int|array<int,array<string,mixed>> Losses by invoice id, <0 if error
	 */
	private function getBadDebts($object, $args)
	{
		global $conf;

		$elements = $object->getBadDebtCustomer(...$args);
		$account = getDolGlobalString('ACCOUNTING_ACCOUNT_BAD_DEBT_VAT');
		if (!is_array($elements) || !$elements || !helvetitdfnIsEnabled('SALES') || $account === '' || $account === '-1') {
			return $elements;
		}

		// Without account of VAT, Dolibarr includes the VAT in the loss
		$conf->global->ACCOUNTING_ACCOUNT_BAD_DEBT_VAT = '';
		$included = $object->getBadDebtCustomer(...$args);
		$conf->global->ACCOUNTING_ACCOUNT_BAD_DEBT_VAT = $account;
		if (!is_array($included)) {
			return $included;
		}

		// A loss follows its invoice, even if it is recorded after the start date
		$limit = helvetitdfnGetDateStart();
		$dates = $limit ? $this->getInvoiceDates('facture', array_keys($elements)) : array();
		foreach ($included as $id => $element) {
			if (!$limit || (isset($dates[$id]) && $dates[$id] >= $limit)) {
				$elements[$id] = $element;
			}
		}

		return $elements;
	}

	/**
	 * Get the date of several invoices
	 *
	 * @param  string $table Table of invoices, without prefix
	 * @param  int[]  $ids   Ids of invoices
	 * @return array<int,int> Id => timestamp
	 */
	private function getInvoiceDates($table, $ids)
	{
		$dates = array();
		if (empty($ids)) {
			return $dates;
		}

		$sql = "SELECT rowid, datef FROM ".$this->db->prefix().$table;
		$sql .= " WHERE rowid IN (".$this->db->sanitize(implode(',', array_map('intval', $ids))).")";
		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
			return $dates;
		}
		while ($obj = $this->db->fetch_object($resql)) {
			$dates[(int) $obj->rowid] = (int) $this->db->jdate($obj->datef);
		}
		$this->db->free($resql);

		return $dates;
	}
}
