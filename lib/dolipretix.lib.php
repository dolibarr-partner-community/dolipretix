<?php
/* Copyright (C) 2026 Opendsi <contact@open-dsi.fr>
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
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    dolipretix/lib/dolipretix.lib.php
 * \ingroup dolipretix
 * \brief   Library files with common functions for Dolipretix
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function dolipretixAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load("dolipretix@dolipretix");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/dolipretix/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("DolipretixApiConfig");
	$head[$h][2] = 'apiconfig';
	$h++;

	$head[$h][0] = dol_buildpath("/dolipretix/admin/events.php", 1);
	$head[$h][1] = $langs->trans("DolipretixEventsConfig");
	$head[$h][2] = 'events';
	$h++;

	$head[$h][0] = dol_buildpath("/dolipretix/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'dolipretix@dolipretix');
	complete_head_from_modules($conf, $langs, null, $head, $h, 'dolipretix@dolipretix', 'remove');

	return $head;
}
