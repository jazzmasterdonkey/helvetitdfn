<?php
/* Copyright (C) 2026 jazzmasterdonkey (https://github.com/jazzmasterdonkey)
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * \file       tests/reports.php
 * \brief      Simple accounting: checks the income and expense reports over HTTP. For test installations only.
 *
 * Run it after seed.php. It replaces the double entry module by the simple one and drops the tables of the ledger,
 * as on an installation that never used it.
 *
 * Usage: php reports.php http://127.0.0.1:PORT /path/to/htdocs
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}
define('NOSESSION', 1);
list(, $url, $htdocs) = $argv;
require rtrim($htdocs, '/').'/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
$cookie = tempnam(sys_get_temp_dir(), 'ck');
$failed = 0;
$conf->entity = 1;

/**
 * Print a failed check
 *
 * @param  string $msg  Message
 * @param  mixed  $got  Value
 * @param  mixed  $want Expected value
 * @return void
 */
function check($msg, $got, $want = true)
{
	global $failed;
	if (is_float($want) ? abs((float) $got - $want) > 0.005 : $got !== $want) {
		$failed++;
		echo '  FAILED '.$msg.': '.json_encode($got).' expected '.json_encode($want)."\n";
	}
}

/**
 * HTTP request
 *
 * @param  string                    $path Path
 * @param  array<string,string|int>  $post POST data
 * @return string
 */
function http($path, $post = array())
{
	global $url, $cookie;
	$c = curl_init($url.$path);
	curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_PROXY => '', CURLOPT_USERAGENT => 'Mozilla/5.0 (test)'));
	if ($post) {
		curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
	}
	$out = (string) curl_exec($c);
	check('page '.$path, curl_getinfo($c, CURLINFO_HTTP_CODE), 200);
	check('errors in '.$path, preg_match('/Fatal error|DB_ERROR|(Warning|Notice|Deprecated)(<\/b>)?: .{0,200}helvetitdfn/', $out, $m) ? $m[0] : '', '');
	curl_close($c);
	return $out;
}

/**
 * Amounts of the last table row that begins with a label
 *
 * @param  string $html  Page
 * @param  string $label Label
 * @return float[]
 */
function row($html, $label)
{
	$res = array();
	preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows);
	foreach ($rows[1] as $row) {
		if (strpos(trim(html_entity_decode(strip_tags($row))), $label) === 0) {
			preg_match_all('/<td[^>]*right[^>]*>(.*?)<\/td>/s', $row, $cells);
			$res = array();
			foreach ($cells[1] as $cell) {
				$res[] = (float) price2num(html_entity_decode(strip_tags($cell)));
			}
		}
	}
	return $res;
}

/**
 * Results of the reports for a mode
 *
 * @param  string $mode Mode
 * @return array<string,float>
 */
function results($mode)
{
	global $langs;
	$year = row(http('/compta/resultat/index.php?date_startyear=2026&date_startmonth=1&date_startday=1&date_endyear=2026&date_endmonth=12&date_endday=31&modecompta='.$mode), $langs->transnoentitiesnoconv('AccountingResult'));
	$html = http('/compta/resultat/clientfourn.php?date_startyear=2026&date_startmonth=1&date_startday=1&date_endyear=2026&date_endmonth=12&date_endday=31&modecompta='.$mode);
	$res = array('year' => end($year), 'lines' => substr_count($html, $langs->transnoentitiesnoconv('HelvetiTDFNReportTitle')));
	foreach (array('Income', 'Outcome', 'Profit') as $k) {
		$res[$k] = row($html, $langs->transnoentitiesnoconv($k));
	}
	return $res;
}

/**
 * Sum of a column
 *
 * @param  string $sql Select
 * @return float
 */
function total($sql)
{
	global $db;
	return (float) $db->fetch_object($db->query($sql))->total;
}

// Simple accounting only, without the tables of the ledger
unActivateModule('modHelvetiTDFN');
unActivateModule('modAccounting');
$db->query('SET FOREIGN_KEY_CHECKS = 0');
foreach (glob(DOL_DOCUMENT_ROOT.'/install/mysql/tables/*-accounting.sql') as $file) {
	$db->query('DROP TABLE IF EXISTS '.$db->prefix().substr(basename($file, '-accounting.sql'), 4));
}
foreach (array('modComptabilite', 'modTax') as $mod) {
	$res = activateModule($mod);
	check('activation '.$mod, implode(',', $res['errors']), '');
}
$conf->setValues($db);
$langs->setDefaultLang(getDolGlobalString('MAIN_LANG_DEFAULT'));
$langs->loadLangs(array('main', 'compta', 'accountancy', 'helvetitdfn@helvetitdfn'));
$p = $db->prefix();
$db->query("UPDATE ".$p."expensereport SET date_valid = date_debut");
$db->query("DELETE FROM ".$p."tva");
$db->query("INSERT INTO ".$p."tva (entity, datep, datev, amount, label) VALUES (1, '2026-07-31', '2026-06-30', 40, 'before'), (1, '2026-08-31', '2026-07-31', 500, 'after')");

$html = http('/index.php');
$html = http('/index.php?mainmenu=home', array('token' => preg_match('/name="token" value="([^"]+)"/', $html, $m) ? $m[1] : '', 'actionlogin' => 'login', 'loginfunction' => 'loginfunction', 'username' => 'admin', 'password' => 'Admin-1234'));
check('login', strpos($html, 'name="password"') === false);

$set = function ($k, $v) use ($db) {
	dolibarr_set_const($db, 'HELVETITDFN_'.$k, $v, 'chaine', 0, '', 1);
};
foreach (array('SALES', 'PURCHASES', 'EXPENSEREPORTS', 'DISCOUNTS') as $k) {
	$set($k, '1');
}

echo 'Dolibarr '.DOL_VERSION."\n";
$std = results('CREANCES-DETTES');
$cash = results('RECETTES-DEPENSES');

$res = activateModule('modHelvetiTDFN');
check('activation', implode(',', $res['errors']), '');
$db->query('SELECT 1');
$conf->setValues($db);
check('double entry module still disabled', isModEnabled('accounting'), false);
$set('DATE_START', '');
$all = results('CREANCES-DETTES');
check('cash report not changed', results('RECETTES-DEPENSES'), $cash);
$set('DATE_START', '2026-07-01');
$dated = results('CREANCES-DETTES');

foreach (array('' => $all, '2026-07-01' => $dated) as $start => $got) {
	$col = function ($table, $date, $filter, $before, $after) use ($p, $start) {
		$s = $start ?: '1970-01-01';
		return total("SELECT SUM(CASE WHEN ".$date." >= '".$s."' THEN ".$after." ELSE ".$before." END) as total FROM ".$p.$table." WHERE ".$filter);
	};
	$sales = $col('facture', 'datef', 'fk_statut IN (1,2)', 'total_ht', 'total_ttc');
	$costs = $col('facture_fourn', 'datef', 'fk_statut IN (1,2)', 'total_ht', 'total_ttc') + $col('expensereport', 'date_valid', 'fk_statut >= 5', 'total_ht', 'total_ttc') + $col('tva', 'datev', '1 = 1', '0', 'amount');
	$label = 'start "'.$start.'" ';
	check($label.'result by year', $got['year'], $sales - $costs);
	check($label.'income', $got['Income'][0], $sales);
	check($label.'expenses', abs($got['Outcome'][0]), $costs);
	check($label.'result by group', $got['Profit'][0], $sales - $costs);
	check($label.'income - expenses with VAT', $got['Income'][1] - abs($got['Outcome'][1]), (float) $got['Profit'][1]);
	check($label.'title', $got['lines'], 1);
}
check('result with VAT', $all['Profit'][1], (float) $all['Profit'][0]);

// Setup page: no ledger table, no discount setting
$html = http('/custom/helvetitdfn/admin/setup.php?x=1');
check('setup page: missing translation', preg_match('/>\s*HelvetiTDFN[A-Z]\w+/', $html), 0);
check('setup page: discounts', strpos($html, 'name="DISCOUNTS"') === false && strpos($html, 'name="SALES"') !== false);

unActivateModule('modHelvetiTDFN');
check('disabled module: standard report', results('CREANCES-DETTES'), $std);

if (getenv('DEBUG')) {
	print_r(array('standard' => $std, 'module' => $all, 'start date' => $dated));
}
echo $failed ? $failed." FAILED\n" : "all checks passed\n";
exit($failed ? 1 : 0);
