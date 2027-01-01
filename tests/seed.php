<?php
/* Copyright (C) 2026 jazzmasterdonkey (https://github.com/jazzmasterdonkey)
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * \file       tests/seed.php
 * \brief      Fill an EMPTY test Dolibarr with fictitious documents. Never run it on a real installation.
 *
 * Usage: php seed.php /path/to/htdocs
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}
define('NOSESSION', 1);
$htdocs = rtrim($argv[1], '/');
require $htdocs.'/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
foreach (array('societe/class/societe', 'compta/facture/class/facture', 'fourn/class/fournisseur.facture', 'expensereport/class/expensereport', 'core/class/discount', 'compta/bank/class/account', 'compta/paiement/class/paiement') as $f) {
	require_once DOL_DOCUMENT_ROOT.'/'.$f.'.class.php';
}

/**
 * Stop on error
 *
 * @param  mixed  $res Result, must be > 0
 * @param  string $msg Step
 * @param  mixed  $obj Object
 * @return int
 */
function ok($res, $msg, $obj = null)
{
	global $db;
	if ($res <= 0) {
		echo 'SEED ERROR '.$msg.' '.($obj ? $obj->error.' '.implode(',', (array) $obj->errors) : '').' '.$db->lasterror()."\n";
		exit(1);
	}
	return (int) $res;
}

$resql = $db->query("SELECT COUNT(*) as nb FROM ".$db->prefix()."facture");
if ($db->fetch_object($resql)->nb > 0) {
	echo "Database is not empty\n";
	exit(1);
}

// Company, administrator, modules
dolibarr_set_const($db, 'MAIN_INFO_SOCIETE_NOM', 'Test SA', 'chaine', 0, '', 1);
dolibarr_set_const($db, 'MAIN_INFO_SOCIETE_COUNTRY', '6:CH:Switzerland', 'chaine', 0, '', 1);
dolibarr_set_const($db, 'MAIN_MONNAIE', 'CHF', 'chaine', 0, '', 1);
dolibarr_set_const($db, 'FACTURE_TVAOPTION', '1', 'chaine', 0, '', 1);
dolibarr_set_const($db, 'MAIN_LANG_DEFAULT', getenv('TESTLANG') ?: 'fr_FR', 'chaine', 0, '', 1);
dolibarr_set_const($db, 'MAIN_VERSION_LAST_INSTALL', DOL_VERSION, 'chaine', 0, '', 0);
dolibarr_set_const($db, 'MAIN_FEATURES_LEVEL', '0', 'chaine', 0, '', 1);
dolibarr_del_const($db, 'MAIN_NOT_INSTALLED', -1);
$conf->setValues($db);
$mysoc->setMysoc($conf);
$user = new User($db);
$user->login = 'admin';
$user->lastname = 'Admin';
$user->admin = 1;
$user->entity = 0;
$user->employee = 1;
$creator = new User($db);
$creator->admin = 1;
$creator->id = 1;
ok($user->create($creator, 1), 'user', $user);
$db->query("UPDATE ".$db->prefix()."user SET admin = 1, entity = 0, pass_crypted = '".$db->escape(dol_hash('Admin-1234'))."', accountancy_code = 'EMP1' WHERE rowid = ".((int) $user->id));
$user->fetch($user->id);
foreach (array('modUser', 'modSociete', 'modFacture', 'modFournisseur', 'modBanque', 'modExpenseReport', 'modAccounting') as $mod) {
	$res = activateModule($mod);
	if (!empty($res['errors'])) {
		echo 'SEED ERROR module '.$mod.' '.implode(',', $res['errors'])."\n";
		exit(1);
	}
}
dolibarr_set_const($db, 'SOCIETE_CODECLIENT_ADDON', 'mod_codeclient_leopard', 'chaine', 0, '', 1);
$conf->setValues($db);
$user->loadRights('', 1);

// Chart of accounts
$db->query("INSERT INTO ".$db->prefix()."accounting_system (rowid, fk_country, pcg_version, label, active) VALUES (9999, 6, 'TEST-CH', 'Test', 1)");
dolibarr_set_const($db, 'CHARTOFACCOUNTS', '9999', 'chaine', 0, '', 1);
$acc = array();
foreach (array('1100' => 'Clients', '1170' => 'Impôt préalable', '2000' => 'Fournisseurs', '2030' => 'Acomptes', '2031' => 'TVA sur acomptes', '2100' => 'Notes de frais', '2200' => 'TVA due', '3000' => 'Ventes A', '3200' => 'Ventes B', '3800' => 'Escomptes accordés', '3805' => 'Pertes sur clients', '4000' => 'Achats', '4900' => 'Escomptes obtenus', '6500' => 'Frais') as $num => $label) {
	ok($db->query("INSERT INTO ".$db->prefix()."accounting_account (entity, datec, fk_pcg_version, pcg_type, account_number, account_parent, label, active) VALUES (1, '".$db->idate(dol_now())."', 'TEST-CH', 'X', '".$num."', 0, '".$db->escape($label)."', 1)") ? 1 : 0, 'account');
	$acc[$num] = (int) $db->last_insert_id($db->prefix().'accounting_account');
}
foreach (array(
	'ACCOUNTING_ACCOUNT_CUSTOMER' => '1100', 'ACCOUNTING_ACCOUNT_SUPPLIER' => '2000', 'ACCOUNTING_ACCOUNT_EXPENSEREPORT' => '2100', 'SALARIES_ACCOUNTING_ACCOUNT_PAYMENT' => '2100',
	'ACCOUNTING_VAT_SOLD_ACCOUNT' => '2200', 'ACCOUNTING_VAT_BUY_ACCOUNT' => '1170', 'ACCOUNTING_VAT_PAY_ACCOUNT' => '2200',
	'ACCOUNTING_ACCOUNT_DISCOUNT_GRANTED' => '3800', 'ACCOUNTING_ACCOUNT_DISCOUNT_RECEIVED' => '4900',
	'ACCOUNTING_ACCOUNT_BAD_DEBT' => '3805', 'ACCOUNTING_ACCOUNT_BAD_DEBT_VAT' => '2200',
	'ACCOUNTING_ACCOUNT_CUSTOMER_DEPOSIT' => '2030', 'ACCOUNTING_ACCOUNT_CUSTOMER_DEPOSIT_FOR_VAT' => '2031', 'ACCOUNTING_LENGTH_GACCOUNT' => '4', 'ACCOUNTING_EXPORT_SEPARATORCSV' => ',', 'ACCOUNTING_ENABLE_EXPORT_DRAFT_JOURNAL' => '1'
) as $k => $v) {
	dolibarr_set_const($db, $k, $v, 'chaine', 0, '', 1);
}
$db->query("INSERT INTO ".$db->prefix()."accounting_fiscalyear (label, date_start, date_end, statut, entity, datec) VALUES ('2026', '2026-01-01', '2026-12-31', 0, 1, '2026-01-01')");
$conf->setValues($db);

$soc = new Societe($db);
$soc->name = 'Client Exemple';
$soc->client = 1;
$soc->fournisseur = 1;
$soc->code_client = 'C1';
$soc->code_fournisseur = 'F1';
$soc->country_id = 6;
$soc->tva_assuj = 1;
$soc->code_compta_client = 'CLI1';
$soc->code_compta_fournisseur = 'FOU1';
ok($soc->create($user), 'thirdparty', $soc);

/**
 * Create a validated customer invoice
 *
 * @param  string                    $date  Date Y-m-d
 * @param  array<array{0:float,1:float,2:string}> $lines Lines: unit price without tax, VAT rate, account
 * @param  int                       $type  Type
 * @param  int                       $source Source invoice of a credit note
 * @return Facture
 */
function sale($date, $lines, $type = 0, $source = 0)
{
	global $db, $user, $soc, $acc;
	$f = new Facture($db);
	$f->socid = $soc->id;
	$f->type = $type;
	$f->date = dol_stringtotime($date.' 00:00:00', 0);
	$f->cond_reglement_id = 1;
	$f->fk_facture_source = $source;
	ok($f->create($user), 'invoice', $f);
	foreach ($lines as $l) {
		$id = ok($f->addline('Line', $l[0], 1, $l[1], 0, 0, 0, 0, '', '', 0, 0, 0, 'HT', 0, 1), 'line', $f);
		$db->query("UPDATE ".$db->prefix()."facturedet SET fk_code_ventilation = ".$acc[$l[2]]." WHERE rowid = ".$id);
	}
	$f->fetch($f->id);
	ok($f->validate($user), 'validate', $f);
	$f->fetch($f->id);
	return $f;
}

/**
 * Create a validated supplier invoice
 *
 * @param  string                    $date  Date Y-m-d
 * @param  array<array{0:float,1:float,2:string}> $lines Lines
 * @param  int                       $type  Type
 * @param  int                       $source Source invoice
 * @return FactureFournisseur
 */
function purchase($date, $lines, $type = 0, $source = 0)
{
	global $db, $user, $soc, $acc;
	static $n = 0;
	$f = new FactureFournisseur($db);
	$f->socid = $soc->id;
	$f->type = $type;
	$f->ref_supplier = 'EXT'.(++$n);
	$f->date = dol_stringtotime($date.' 00:00:00', 0);
	$f->fk_facture_source = $source;
	ok($f->create($user), 'supplier invoice', $f);
	foreach ($lines as $l) {
		ok($f->addline('Line', $l[0], $l[1], 0, 0, 1, 0, 0, '', '', 0, 0, 'HT', 1), 'supplier line', $f);
		$db->query("UPDATE ".$db->prefix()."facture_fourn_det SET fk_code_ventilation = ".$acc[$l[2]]." WHERE fk_facture_fourn = ".((int) $f->id)." AND fk_code_ventilation = 0");
	}
	$f->fetch($f->id);
	ok($f->validate($user), 'supplier validate', $f);
	$f->fetch($f->id);
	return $f;
}

/**
 * Close an invoice with a discount: everything except this amount was paid
 *
 * @param  Facture|FactureFournisseur $f        Invoice
 * @param  float                      $discount Discount, VAT included
 * @param  string                     $date     Date Y-m-d
 * @param  string                     $code     Reason
 * @return void
 */
function discount($f, $discount, $date, $code = 'discount_vat')
{
	global $db, $user;
	$supplier = $f instanceof FactureFournisseur;
	$p = $db->prefix();
	$amount = (float) price2num($f->total_ttc - $discount, 'MT');
	if ($supplier) {
		$db->query("INSERT INTO ".$p."paiementfourn (ref, entity, datep, amount, fk_paiement) VALUES ('T".$f->id."', 1, '".$date."', ".$amount.", 2)");
		$pid = $db->last_insert_id($p.'paiementfourn');
		$db->query("INSERT INTO ".$p."paiementfourn_facturefourn (fk_paiementfourn, fk_facturefourn, amount) VALUES (".$pid.", ".$f->id.", ".$amount.")");
	} else {
		$db->query("INSERT INTO ".$p."paiement (ref, entity, datep, amount, fk_paiement) VALUES ('T".$f->id."', 1, '".$date."', ".$amount.", 2)");
		$pid = $db->last_insert_id($p.'paiement');
		$db->query("INSERT INTO ".$p."paiement_facture (fk_paiement, fk_facture, amount) VALUES (".$pid.", ".$f->id.", ".$amount.")");
	}
	ok($f->setPaid($user, $code, 'test'), 'setPaid', $f);
	$db->query("UPDATE ".$p.($supplier ? 'facture_fourn' : 'facture')." SET date_closing = '".$date." 10:00:00' WHERE rowid = ".$f->id);
}

$refs = array();
// Before the start date
$f = sale('2026-06-15', array(array(1000, 8.1, '3000')));
$refs['S_OLD'] = $f->ref;
discount($f, 21.62, '2026-07-21');
$refs['P_OLD'] = purchase('2026-06-20', array(array(300, 8.1, '4000')))->ref;
// After it. S1: two rates, two accounts, a line without VAT, amounts that need rounding, more than 1000
$f = sale('2026-07-05', array(array(12345.67, 8.1, '3000'), array(333.33, 2.6, '3200'), array(0.35, 8.1, '3000'), array(24, 0, '3000'), array(17.77, 2.6, '3000')));
$refs['S1'] = $f->ref;
$refs['S_CN'] = sale('2026-07-10', array(array(-100, 8.1, '3000')), 2, $f->id)->ref;
$f = sale('2026-07-12', array(array(50000, 8.1, '3000'), array(20000, 2.6, '3200')));
$refs['S_DISC'] = $f->ref;
discount($f, 1491.40, '2026-07-20');
$f = purchase('2026-07-06', array(array(500, 8.1, '4000'), array(99.99, 2.6, '4000')));
$refs['P1'] = $f->ref;
$refs['P_CN'] = purchase('2026-07-07', array(array(-50, 8.1, '4000')), 2, $f->id)->ref;
$f = purchase('2026-07-08', array(array(2000, 8.1, '4000'), array(1000, 2.6, '4000')));
$refs['P_DISC'] = $f->ref;
discount($f, 63.76, '2026-07-22');
// Losses on bad customers: half of an old invoice, half of an invoice with two rates, a whole invoice
$f = sale('2026-06-16', array(array(1000, 8.1, '3000')));
$refs['S_LOST_OLD'] = $f->ref;
discount($f, 540.50, '2026-07-23', 'badcustomer');
$f = sale('2026-07-13', array(array(1000, 8.1, '3000'), array(1000, 2.6, '3200')));
$refs['S_LOST'] = $f->ref;
discount($f, 1053.50, '2026-07-23', 'badcustomer');
$f = sale('2026-07-14', array(array(100, 8.1, '3000')));
$refs['S_LOST_ALL'] = $f->ref;
ok($f->setCanceled($user, 'badcustomer', 'test'), 'setCanceled', $f);
$db->query("UPDATE ".$db->prefix()."facture SET date_closing = '2026-07-24 10:00:00' WHERE rowid = ".((int) $f->id));
// Expense reports
foreach (array('E_OLD' => '2026-06-08', 'E1' => '2026-07-08') as $k => $d) {
	$e = new ExpenseReport($db);
	$e->date_debut = dol_stringtotime($d.' 00:00:00', 0);
	$e->date_fin = $e->date_debut;
	$e->fk_user_author = $user->id;
	$e->fk_user_validator = $user->id;
	ok($e->create($user), 'expense report', $e);
	ok($e->addline(1, 108.10, 1, 8.1, $e->date_debut, 'Test'), 'expense line', $e);
	$db->query("UPDATE ".$db->prefix()."expensereport_det SET fk_code_ventilation = ".$acc['6500']." WHERE fk_expensereport = ".((int) $e->id));
	$refs[$k] = 'ER-'.$k;
	$db->query("UPDATE ".$db->prefix()."expensereport SET fk_statut = 5, ref = '".$refs[$k]."' WHERE rowid = ".((int) $e->id));
}
// Down payments (option of Dolibarr 24): one before and one after the start date, used by the same invoice
if (version_compare(DOL_VERSION, '24.0.0-alpha', '>=')) {
	dolibarr_set_const($db, 'ACCOUNTING_MANAGE_CUSTOMER_DEPOSIT_IN_INVOICE', '1', 'chaine', 0, '', 1);
	$ids = array();
	foreach (array('D_OLD' => array('2026-06-25', 200), 'D1' => array('2026-07-02', 100)) as $k => $v) {
		$f = sale($v[0], array(array($v[1], 8.1, '2030')), 3);
		$refs[$k] = $f->ref;
		$db->query("UPDATE ".$db->prefix()."facture SET paye = 1, fk_statut = 2 WHERE rowid = ".((int) $f->id));
		$r = new DiscountAbsolute($db);
		$r->description = '(DEPOSIT)';
		$r->socid = $soc->id;
		$r->fk_soc = $soc->id;
		$r->fk_facture_source = $f->id;
		$r->amount_ht = $r->total_ht = $f->total_ht;
		$r->amount_tva = $r->total_tva = $f->total_tva;
		$r->amount_ttc = $r->total_ttc = $f->total_ttc;
		$r->tva_tx = 8.1;
		$ids[] = ok($r->create($user), 'discount', $r);
	}
	$f = sale('2026-07-25', array(array(1000, 8.1, '3000')));
	$refs['S_DEP'] = $f->ref;
	foreach ($ids as $id) {
		$r = new DiscountAbsolute($db);
		$r->fetch($id);
		ok($r->link_to_invoice(0, $f->id), 'link', $r);
	}
}
file_put_contents(DOL_DATA_ROOT.'/refs.json', json_encode($refs));
echo "seed ok ".DOL_VERSION."\n";
