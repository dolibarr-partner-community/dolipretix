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
 * \file    dolipretix/admin/setup.php
 * \ingroup dolipretix
 * \brief   Dolipretix API configuration page.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"] . "/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1)) . "/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1)) . "/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1))) . "/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1))) . "/main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT . "/core/lib/admin.lib.php";
require_once DOL_DOCUMENT_ROOT . '/core/lib/security.lib.php';
dol_include_once('/dolipretix/lib/dolipretix.lib.php');

$langs->loadLangs(array("admin", "dolipretix@dolipretix"));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');


/*
 * Actions
 */

if ($action == 'update') {
	if (GETPOST('token', 'alpha') !== currentToken()) {
		accessforbidden();
	}
	dolibarr_set_const($db, 'DOLIPRETIX_PRETIX_URL', GETPOST('DOLIPRETIX_PRETIX_URL', 'alpha'), 'chaine', 0, '', $conf->entity);

	$pretixToken = GETPOST('DOLIPRETIX_PRETIX_TOKEN', 'none');
	if (!empty($pretixToken)) {
		dolibarr_set_const($db, 'DOLIPRETIX_PRETIX_TOKEN', dolEncrypt($pretixToken), 'chaine', 0, '', $conf->entity);
	}

	dolibarr_set_const($db, 'DOLIPRETIX_PRETIX_ORGANIZER', GETPOST('DOLIPRETIX_PRETIX_ORGANIZER', 'alpha'), 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'DOLIPRETIX_NOTIFY_EMAIL', GETPOST('DOLIPRETIX_NOTIFY_EMAIL', 'alpha'), 'chaine', 0, '', $conf->entity);

	setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
}


/*
 * View
 */

$form = new Form($db);

$title = "DolipretixSetup";
$help_url = '';

llxHeader('', $langs->trans($title), $help_url, '', 0, 0, '', '', '', 'mod-dolipretix page-admin');

$linkback = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans("BackToModuleList") . '</a>';
print load_fiche_titre($langs->trans($title), $linkback, 'title_setup');

$head = dolipretixAdminPrepareHead();
print dol_get_fiche_head($head, 'apiconfig', $langs->trans($title), -1, "dolipretix@dolipretix");

print '<form method="POST" action="' . $_SERVER["PHP_SELF"] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="update">';

print '<table class="noborder centpercent">';

print '<tr class="liste_titre">';
print '<td>' . $langs->trans("Parameter") . '</td>';
print '<td>' . $langs->trans("Value") . '</td>';
print '</tr>';

// URL Pretix
print '<tr class="oddeven">';
print '<td class="titlefield">' . $form->textwithpicto($langs->trans("DolipretixPretixUrl"), $langs->trans("DolipretixPretixUrlHelp")) . '</td>';
print '<td><input type="text" name="DOLIPRETIX_PRETIX_URL" value="' . dol_escape_htmltag(getDolGlobalString('DOLIPRETIX_PRETIX_URL')) . '" class="minwidth400" placeholder="https://pretix.eu"></td>';
print '</tr>';

// Token API
print '<tr class="oddeven">';
print '<td>' . $form->textwithpicto($langs->trans("DolipretixPretixToken"), $langs->trans("DolipretixPretixTokenHelp")) . '</td>';
print '<td><input type="password" name="DOLIPRETIX_PRETIX_TOKEN" value="" class="minwidth400" placeholder="' . (getDolGlobalString('DOLIPRETIX_PRETIX_TOKEN') ? '********' : '') . '"></td>';
print '</tr>';

// Organisateur
print '<tr class="oddeven">';
print '<td>' . $form->textwithpicto($langs->trans("DolipretixPretixOrganizer"), $langs->trans("DolipretixPretixOrganizerHelp")) . '</td>';
print '<td><input type="text" name="DOLIPRETIX_PRETIX_ORGANIZER" value="' . dol_escape_htmltag(getDolGlobalString('DOLIPRETIX_PRETIX_ORGANIZER')) . '" class="minwidth200" placeholder="acme"></td>';
print '</tr>';

// Email notification
print '<tr class="oddeven">';
print '<td>' . $form->textwithpicto($langs->trans("DolipretixNotifyEmail"), $langs->trans("DolipretixNotifyEmailHelp")) . '</td>';
print '<td><input type="email" name="DOLIPRETIX_NOTIFY_EMAIL" value="' . dol_escape_htmltag(getDolGlobalString('DOLIPRETIX_NOTIFY_EMAIL')) . '" class="minwidth300"></td>';
print '</tr>';

print '</table>';

print '<div class="center">';
print '<input type="submit" class="button button-save" value="' . $langs->trans("Save") . '">';
print '</div>';

print '</form>';

// Test connection button
print '<br>';
print '<div class="center">';
print '<button type="button" id="testconnection" class="button">' . $langs->trans("DolipretixTestConnection") . '</button>';
print ' <span id="testresult"></span>';
print '</div>';

print dol_get_fiche_end();

// JavaScript for test connection
print '<script type="text/javascript">
$(document).ready(function() {
	$("#testconnection").click(function() {
		var btn = $(this);
		btn.prop("disabled", true);
		$("#testresult").html(\'<i class="fa fa-spinner fa-spin"></i>\');
		$.ajax({
			url: "' . dol_buildpath("/dolipretix/ajax/testconnection.php", 1) . '",
			method: "POST",
			data: { token: "' . newToken() . '" },
			dataType: "json",
			success: function(response) {
				if (response.success) {
					$("#testresult").html(\'<span class="ok">\' + response.message + \'</span>\');
				} else {
					$("#testresult").html(\'<span class="error">\' + response.message + \'</span>\');
				}
			},
			error: function() {
				$("#testresult").html(\'<span class="error">Request failed</span>\');
			},
			complete: function() { btn.prop("disabled", false); }
		});
	});
});
</script>';

llxFooter();
$db->close();
