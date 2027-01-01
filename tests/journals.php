<?php
/* Copyright (C) 2026 jazzmasterdonkey (https://github.com/jazzmasterdonkey)
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * \file       tests/journals.php
 * \brief      Uses the real journal pages over HTTP, then checks the ledger. For test installations only: empties the ledger.
 *
 * Usage: php journals.php http://127.0.0.1:PORT /path/to/htdocs
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}
define('NOSESSION', 1);
list(, $url, $htdocs) = $argv;
require rtrim($htdocs, '/').'/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
$refs = json_decode(file_get_contents(DOL_DATA_ROOT.'/refs.json'), true);
$names = array_flip($refs);
$cookie = tempnam(sys_get_temp_dir(), 'ck');
$failed = 0;
$conf->entity = 1;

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
	if (curl_getinfo($c, CURLINFO_HTTP_CODE) != 200 || preg_match('/Fatal error|DB_ERROR|(Warning|Notice|Deprecated)(<\/b>)?: .{0,200}helvetitdfn/', $out, $m)) {
		check(false, 'page '.$path.' HTTP '.curl_getinfo($c, CURLINFO_HTTP_CODE).' '.($m[0] ?? '').' '.substr(strip_tags(strstr($out, $m[0] ?? 'zzz') ?: ''), 0, 300));
	}
	curl_close($c);
	return $out;
}

/**
 * Disable the module, in the database and in the current process
 *
 * @return void
 */
function disableModule()
{
	global $conf;
	unActivateModule('modHelvetiTDFN');
	unset($conf->global->MAIN_MODULE_HELVETITDFN, $conf->modules['helvetitdfn']);
}

/**
 * Print a failed check
 *
 * @param  bool   $cond Condition
 * @param  string $msg  Message
 * @return void
 */
function check($cond, $msg)
{
	global $failed;
	if (!$cond) {
		$failed++;
		echo "  FAILED ".$msg."\n";
	}
}

/**
 * Get the token of a page
 *
 * @param  string $html Page
 * @return string
 */
function token($html)
{
	return preg_match('/name="token" value="([^"]+)"/', $html, $m) ? $m[1] : '';
}

/**
 * Run a journal page
 *
 * @param  string $page   Page
 * @param  int    $nature Nature of journal
 * @param  string $from   Date d/m/Y
 * @param  string $to     Date d/m/Y
 * @param  string $action Action
 * @return string
 */
function journal($page, $nature, $from, $to, $action = '')
{
	global $db;
	$obj = $db->fetch_object($db->query("SELECT rowid FROM ".$db->prefix()."accounting_journal WHERE nature = ".((int) $nature)." ORDER BY rowid"));
	$post = array('action' => $action, 'in_bookkeeping' => 'notyet');
	foreach (array('date_start' => $from, 'date_end' => $to) as $k => $d) {
		$p = explode('/', $d);
		$post += array($k => $d, $k.'day' => $p[0], $k.'month' => $p[1], $k.'year' => $p[2]);
	}
	$path = '/accountancy/journal/'.$page.'?id_journal='.$obj->rowid;
	$post['token'] = token(http($path));
	return http($path, $post);
}

/**
 * Read the ledger: ref => account => amount (debit positive)
 *
 * @return array<string,array<string,float>>
 */
function ledger()
{
	global $db, $names;
	$res = array();
	$resql = $db->query("SELECT doc_ref, code_journal, numero_compte, debit, credit FROM ".$db->prefix()."accounting_bookkeeping ORDER BY rowid");
	while ($obj = $db->fetch_object($resql)) {
		$ref = $obj->doc_ref;
		if (preg_match('/\(([^)]+)\)$/', $ref, $m)) {
			$ref = $m[1];
		}
		$key = ($names[$ref] ?? $ref).($obj->code_journal == 'OD' ? '/discount' : '');
		$res[$key][] = $obj->numero_compte.' '.sprintf('%+.2f', $obj->debit - $obj->credit);
	}
	foreach ($res as &$lines) {
		sort($lines);
	}
	ksort($res);
	return $res;
}

/**
 * Transfer all journals and return the ledger
 *
 * @param  string[][] $periods Periods
 * @return array<string,array<string,float>>
 */
function transfer($periods = array(array('01/06/2026', '30/06/2026'), array('01/07/2026', '31/07/2026')))
{
	global $db;
	$db->query("DELETE FROM ".$db->prefix()."accounting_bookkeeping");
	foreach ($periods as $p) {
		foreach (array('sellsjournal.php' => 2, 'purchasesjournal.php' => 3, 'expensereportsjournal.php' => 5, 'variousjournal.php' => 1) as $page => $nature) {
			$html = journal($page, $nature, $p[0], $p[1], 'writebookkeeping');
			if (getenv('DEBUG') && preg_match_all('/jnotify\("(.*?)"/s', $html, $m)) {
				echo '  '.$page.' '.implode(' | ', $m[1])."\n";
			}
		}
	}
	return ledger();
}

$html = http('/index.php');
$html = http('/index.php?mainmenu=home', array('token' => token($html), 'actionlogin' => 'login', 'loginfunction' => 'loginfunction', 'username' => 'admin', 'password' => 'Admin-1234'));
if (strpos($html, 'name="password"') !== false || strpos($html, 'mainmenu=accountancy') === false) {
	echo "Login failed\n".substr(trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<script.*?<.script>/s', '', $html)))), 0, 600)."\n";
	exit(1);
}

$set = function ($k, $v) use ($db) {
	dolibarr_set_const($db, 'HELVETITDFN_'.$k, $v, 'chaine', 0, '', 1);
};
foreach (array('SALES', 'PURCHASES', 'EXPENSEREPORTS', 'DISCOUNTS') as $k) {
	$set($k, '1');
}

echo "Dolibarr ".DOL_VERSION."\n";
disableModule();
$std = transfer();
$res = activateModule('modHelvetiTDFN');
check(empty($res['errors']), 'activation '.implode(',', $res['errors'] ?? array()));
$set('DATE_START', '');
$all = transfer();
$set('DATE_START', '2026-07-01');
$dated = transfer();
$across = transfer(array(array('01/06/2026', '31/07/2026')));
$dated2 = null;
disableModule();
$back = transfer();

if (getenv('DEBUG')) {
	foreach (array('std' => $std, 'all' => $all, 'dated' => $dated, 'across' => $across) as $k => $t) {
		echo "== ".$k."\n";
		foreach ($t as $ref => $lines) {
			echo '  '.str_pad($ref, 18).implode(' ; ', $lines)."\n";
		}
	}
}

$isvat = function ($l) {
	return in_array(substr($l, 0, 4), array('1170', '2200', '2031'));
};
$sum = function ($lines, $acc = null) {
	$t = 0;
	foreach ($lines as $l) {
		if (!$acc || substr($l, 0, 4) == $acc) {
			$t += (float) substr($l, 5);
		}
	}
	return round($t, 2);
};
$discounts = version_compare(DOL_VERSION, '23.0.0-alpha', '>=');
check(count($std) >= ($discounts ? 11 : 10), 'standard transfer: only '.count($std).' documents');
check($std == $back, 'disabled module: standard entries');
foreach ($refs as $name => $ref) {
	foreach (array($name, $name.'/discount') as $key) {
		if (!isset($std[$key]) && !isset($all[$key])) {
			check($key != $name, $key.' not transferred');
			continue;
		}
		if (isset($std[$key])) {
			check((bool) array_filter($std[$key], $isvat), $key.' standard has VAT lines');
		}
		check(isset($all[$key]), $key.' not transferred VAT included');
		$lines = $all[$key] ?? array();
		check(!array_filter($lines, $isvat), $key.' has VAT lines: '.implode(' ; ', $lines));
		check($sum($lines) == 0.0, $key.' is balanced');
		if (isset($std[$key])) {
			foreach (array('1100', '2000', '2100') as $a) {
				check($sum($lines, $a) == $sum($std[$key], $a), $key.' third party amount');
			}
		}
		// Start date: old documents (and their discounts) standard, others VAT included
		$expected = substr($name, -4) == '_OLD' ? ($std[$key] ?? null) : ($name == 'S_DEP' ? null : $all[$key]);
		if ($expected !== null) {
			check(($dated[$key] ?? null) == $expected, $key.' with start date: '.implode(' ; ', $dated[$key] ?? array()));
		}
		// Period across the start date: purchases and expense reports after it must wait
		if (in_array($key, array('P1', 'P_CN', 'P_DISC', 'E1'))) {
			check(!isset($across[$key]), $key.' must not be transferred with a period across the start date');
		} else {
			check(($across[$key] ?? null) == ($dated[$key] ?? null), $key.' with a period across the start date');
		}
	}
}

// Exact entries
$exact = array(
	'S1' => array('1100 +13730.28', '3000 -13388.28', '3200 -342.00'),
	'S_CN' => array('1100 -108.10', '3000 +108.10'),
	'P1' => array('2000 -643.09', '4000 +643.09'),
	'P_CN' => array('2000 +54.05', '4000 -54.05'),
	'E1' => array('2100 -108.10', '6500 +108.10'),
);
if ($discounts) {
	$exact['S_DISC/discount'] = array('1100 -1491.40', '3800 +1491.40');
	$exact['P_DISC/discount'] = array('2000 +63.76', '4900 -63.76');
}
require_once DOL_DOCUMENT_ROOT.'/accountancy/class/accountingjournal.class.php';
$baddebts = method_exists('AccountingJournal', 'getBadDebtCustomer');
if ($baddebts) {
	$exact['S_LOST/discount'] = array('1100 -1053.50', '3805 +1053.50');
	$exact['S_LOST_ALL/discount'] = array('1100 -108.10', '3805 +108.10');
	check(($dated['S_LOST_OLD/discount'] ?? null) == array('1100 -540.50', '2200 +40.50', '3805 +500.00'), 'old loss with start date');
}
foreach ($exact as $k => $lines) {
	check(($all[$k] ?? null) == $lines, $k.' expected '.implode(' ; ', $lines).' got '.implode(' ; ', $all[$k] ?? array()));
}
if (isset($refs['S_DEP'])) {
	// 1 invoice of 1081.00, minus a down payment of 216.20 recorded with VAT and one of 108.10 recorded VAT included
	$lines = array('1100 +1081.00', '1100 -324.30', '2030 +308.10', '2031 +16.20', '3000 -1081.00');
	check($dated['S_DEP'] == $lines, 'S_DEP with start date: '.implode(' ; ', $dated['S_DEP']));
}

// Preview and CSV export show the same thing as the ledger
activateModule('modHelvetiTDFN');
$set('DATE_START', '');
$db->query("DELETE FROM ".$db->prefix()."accounting_bookkeeping");
foreach (array('sellsjournal.php' => 2, 'purchasesjournal.php' => 3, 'expensereportsjournal.php' => 5, 'variousjournal.php' => 1) as $page => $nature) {
	if ($nature == 1 && !$discounts) {
		continue;
	}
	$html = journal($page, $nature, '01/06/2026', '31/07/2026');
	check(substr_count($html, 'class="oddeven"') > 1, 'preview '.$page.' is empty');
	check(!preg_match('/<td>\s*(1170|2200|2031)\s*<\/td>/', $html), 'preview '.$page.' has VAT lines');
	$csv = journal($page, $nature, '01/06/2026', '31/07/2026', 'exportcsv');
	check(substr_count($csv, "\n") > 1 && strpos($csv, '<html') === false, 'export '.$page);
	check(!preg_match('/"(1170|2200|2031)"/', $csv), 'export '.$page.' has VAT lines');
	if ($nature == 1) {
		check(substr_count($csv, html_entity_decode('Escompte accord&eacute;')) + substr_count($csv, 'Escompte accord&eacute;') == 4 || $langs->defaultlang != 'fr_FR', 'export: labels of discounts');
	}
	if (getenv('DEBUG')) {
		echo $csv;
	}
}

// Setup page
$html = http('/custom/helvetitdfn/admin/setup.php?x=1');
check(strpos($html, 'HelvetiTDFN') === false || !preg_match('/>HelvetiTDFN[A-Z]/', $html), 'setup page: missing translation');
http('/custom/helvetitdfn/admin/setup.php?x=1', array('token' => token($html), 'action' => 'update', 'SALES' => 1, 'datestart' => '01/07/2026', 'datestartday' => '1', 'datestartmonth' => '7', 'datestartyear' => '2026'));
$conf->setValues($db);
check(getDolGlobalString('HELVETITDFN_DATE_START') === '2026-07-01' && getDolGlobalString('HELVETITDFN_PURCHASES') === '0' && getDolGlobalString('HELVETITDFN_SALES') === '1', 'setup page: save');
$partial = transfer();
check(($partial['P1'] ?? 0) == $std['P1'] && ($partial['S1'] ?? 0) == $all['S1'], 'only sales enabled');
if ($baddebts) {
	check(($partial['S_LOST/discount'] ?? 0) == $all['S_LOST/discount'] && ($partial['S_DISC/discount'] ?? 0) == $std['S_DISC/discount'], 'only sales enabled: losses VAT included, discounts standard');
}

echo $failed ? $failed." FAILED\n" : "all checks passed (".count($refs)." documents)\n";
exit($failed ? 1 : 0);
