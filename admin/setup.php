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
 * \file       admin/setup.php
 * \brief      Setup page of HelvetiTDFN
 */

// Load Dolibarr environment (works from htdocs/custom/ or htdocs/)
$res = 0;
if (!$res && !empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
	$res = @include $_SERVER['CONTEXT_DOCUMENT_ROOT'].'/main.inc.php';
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1)).'/main.inc.php')) {
	$res = @include substr($tmp, 0, ($i + 1)).'/main.inc.php';
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1))).'/main.inc.php')) {
	$res = @include dirname(substr($tmp, 0, ($i + 1))).'/main.inc.php';
}
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once __DIR__.'/../lib/helvetitdfn.lib.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */

$langs->loadLangs(array('admin', 'accountancy', 'helvetitdfn@helvetitdfn'));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$kinds = array('SALES' => 'HelvetiTDFNSales', 'PURCHASES' => 'HelvetiTDFNPurchases', 'EXPENSEREPORTS' => 'HelvetiTDFNExpenseReports', 'DISCOUNTS' => 'HelvetiTDFNDiscounts');
$double = isModEnabled('accounting');
if (!$double) {
	unset($kinds['DISCOUNTS']);	// the reports of simple accounting do not handle discounts
}

/*
 * Actions
 */

if ($action == 'update') {
	$error = 0;
	foreach ($kinds as $kind => $label) {
		if (dolibarr_set_const($db, 'HELVETITDFN_'.$kind, GETPOSTINT($kind) ? '1' : '0', 'chaine', 0, '', $conf->entity) <= 0) {
			$error++;
		}
	}
	$date = '';
	if (GETPOSTINT('datestartyear')) {
		$date = sprintf('%04d-%02d-%02d', GETPOSTINT('datestartyear'), GETPOSTINT('datestartmonth'), GETPOSTINT('datestartday'));
	}
	if (dolibarr_set_const($db, 'HELVETITDFN_DATE_START', $date, 'chaine', 0, '', $conf->entity) <= 0) {
		$error++;
	}
	if ($error) {
		setEventMessages($langs->trans('Error'), null, 'errors');
	} else {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

/*
 * View
 */

$form = new Form($db);
llxHeader('', $langs->trans('HelvetiTDFNSetup'), '', '', 0, 0, '', '', '', 'mod-helvetitdfn page-admin');

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('HelvetiTDFNSetup'), $linkback, 'title_setup');

print '<span class="opacitymedium">'.$langs->trans($double ? 'HelvetiTDFNIntro' : 'HelvetiTDFNIntroSimple').'</span><br><br>';

print info_admin($langs->trans('HelvetiTDFNDisclaimer'), 0, 0, 'warning');

if (!$double && !isModEnabled('comptabilite')) {
	print info_admin($langs->trans('HelvetiTDFNNoAccounting'), 0, 0, 'warning');
}

// Without a start date, documents of the past that are not transferred yet would be recorded VAT included too
if ($double && !helvetitdfnGetDateStart()) {
	$resql = $db->query("SELECT rowid FROM ".$db->prefix()."accounting_bookkeeping WHERE entity = ".((int) $conf->entity).$db->plimit(1));
	if ($resql && $db->num_rows($resql)) {
		print info_admin($langs->trans('HelvetiTDFNNoDateWarning'), 0, 0, 'warning');
	}
}

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';

print '<tr class="oddeven"><td class="titlefieldmiddle">'.$langs->trans('HelvetiTDFNDateStart').'<br><span class="opacitymedium small">'.$langs->trans($double ? 'HelvetiTDFNDateStartHelp' : 'HelvetiTDFNDateStartHelpSimple').'</span></td><td>';
print $form->selectDate(helvetitdfnGetDateStart() ?: -1, 'datestart', 0, 0, 1, '', 1, 0);
print '</td></tr>';

foreach ($kinds as $kind => $label) {
	print '<tr class="oddeven"><td><label for="'.$kind.'">'.$langs->trans($label).'</label><br><span class="opacitymedium small">'.$langs->trans($label.($double ? 'Help' : 'HelpSimple')).'</span></td><td>';
	print '<input type="checkbox" id="'.$kind.'" name="'.$kind.'" value="1"'.(helvetitdfnIsEnabled($kind) ? ' checked' : '').'>';
	print '</td></tr>';
}

print '</table></div>';
print '<div class="center"><input type="submit" class="button button-save" value="'.dol_escape_htmltag($langs->trans('Save')).'"></div>';
print '</form>';

llxFooter();
$db->close();
