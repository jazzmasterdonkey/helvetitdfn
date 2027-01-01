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
 * \file       core/modules/modHelvetiTDFN.class.php
 * \brief      Module descriptor of HelvetiTDFN
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for module HelvetiTDFN
 */
class modHelvetiTDFN extends DolibarrModules
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 500732;	// unique id of this module; change it if it collides with another custom module
		$this->rights_class = 'helvetitdfn';
		// Family (section of the module list): "financial" by default. To group the module in a section of your own,
		// create the constant HELVETITDFN_FAMILY with the section label (Home > Setup > Other setup).
		$this->family = 'financial';
		$family = trim(getDolGlobalString('HELVETITDFN_FAMILY'));
		$familykey = dol_strtolower(preg_replace('/[^A-Za-z0-9_]/', '', $family));
		if ($familykey !== '') {
			$this->family = $familykey;
			$this->familyinfo = array($familykey => array('position' => '000', 'label' => $family));
		}
		$this->module_position = '91';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'ModuleHelvetiTDFNDesc';	// translated in langs/
		$this->descriptionlong = 'ModuleHelvetiTDFNDesc';	// README-xx.md is shown when present
		$this->editor_name = 'HelvetiTDFN';
		$this->version = '1.2.1';
		// Read when the user clicks on "check for updates" in the module list. The file is attached to each release by the workflow.
		$this->url_last_version = 'https://github.com/jazzmasterdonkey/helvetitdfn/releases/latest/download/version.txt';
		$this->const_name = 'MAIN_MODULE_'.dol_strtoupper($this->name);
		$this->picto = 'accountancy';

		$this->module_parts = array(
			'triggers' => 0,
			'hooks' => array(
				'data' => array('sellsjournal', 'purchasesjournal', 'expensereportsjournal', 'accountingjournaldao', 'externalbalance'),
				'entity' => '0',
			),
		);

		$this->dirs = array();
		$this->config_page_url = array('setup.php@helvetitdfn');
		$this->hidden = false;
		$this->depends = array('modFacture');	// works with modAccounting (double entry) or modComptabilite (simple)
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('helvetitdfn@helvetitdfn');
		$this->phpmin = array(7, 4);
		$this->need_dolibarr_version = array(21, 0);	// hook processingJournalData and constants ACCOUNTING_xxx_DO_NOT_DISPATCH_TAXES
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		// Settings are not declared here on purpose: they must survive a disable/enable cycle.
		$this->const = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Function called when module is enabled.
	 *
	 * @param  string $options Options when enabling module ('', 'noboxes')
	 * @return int             1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		return $this->_init(array(), $options);
	}

	/**
	 * Function called when module is disabled.
	 *
	 * @param  string $options Options when disabling module ('', 'noboxes')
	 * @return int             1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		return $this->_remove(array(), $options);
	}
}
