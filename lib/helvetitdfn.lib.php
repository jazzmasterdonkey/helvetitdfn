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
 * \file       lib/helvetitdfn.lib.php
 * \brief      Settings of HelvetiTDFN
 */

/**
 * Say if a kind of document must be recorded VAT included.
 *
 * @param  string $kind 'SALES', 'PURCHASES', 'EXPENSEREPORTS' or 'DISCOUNTS'
 * @return bool         True if enabled (default)
 */
function helvetitdfnIsEnabled($kind)
{
	return (bool) getDolGlobalInt('HELVETITDFN_'.$kind, 1);
}

/**
 * First day on which documents are recorded VAT included.
 *
 * @return int Timestamp of the day at 00:00, or 0 if there is no limit
 */
function helvetitdfnGetDateStart()
{
	if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', getDolGlobalString('HELVETITDFN_DATE_START'), $reg)) {
		return 0;
	}

	return (int) dol_mktime(0, 0, 0, (int) $reg[2], (int) $reg[3], (int) $reg[1]);
}
