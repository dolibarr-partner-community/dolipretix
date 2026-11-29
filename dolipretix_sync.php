<?php
/* Copyright (C) 2026 Opendsi <contact@open-dsi.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    dolipretix/dolipretix_sync.php
 * \ingroup dolipretix
 * \brief   Tools page for manual Pretix contact synchronization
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
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
dol_include_once('/dolipretix/lib/dolipretix.lib.php');

$langs->loadLangs(array("dolipretix@dolipretix", "categories"));

// Check permission
if (!$user->hasRight('dolipretix', 'read')) {
	accessforbidden();
}

$canSync = $user->hasRight('dolipretix', 'sync');


/*
 * View
 */

llxHeader('', $langs->trans("DolipretixSync"), '', '', 0, 0, '', '', '', 'mod-dolipretix page-sync');

print load_fiche_titre($langs->trans("DolipretixSync"), '', 'dolipretix@dolipretix');

// Load associations with category names, grouped by event
$events = array();
$sql = "SELECT de.pretix_event_slug, de.pretix_event_name, de.pretix_item_id, de.pretix_item_name, de.fk_category, de.last_sync, c.label as category_label";
$sql .= " FROM " . $db->prefix() . "dolipretix_events as de";
$sql .= " LEFT JOIN " . $db->prefix() . "categorie as c ON c.rowid = de.fk_category";
$sql .= " ORDER BY de.pretix_event_name, de.pretix_item_id";
$resql = $db->query($sql);
if ($resql) {
	while ($obj = $db->fetch_object($resql)) {
		$slug = $obj->pretix_event_slug;
		if (!isset($events[$slug])) {
			$events[$slug] = array('name' => $obj->pretix_event_name, 'slug' => $slug, 'global' => null, 'items' => array());
		}
		if (is_null($obj->pretix_item_id)) {
			$events[$slug]['global'] = $obj;
		} else {
			$events[$slug]['items'][] = $obj;
		}
	}
}

if (empty($events)) {
	print '<div class="opacitymedium">' . $langs->trans('DolipretixNoEvents') . '</div>';
	print '<br><a href="' . dol_buildpath('/dolipretix/admin/events.php', 1) . '" class="button">' . $langs->trans('DolipretixEventsConfig') . '</a>';
} else {
	// Sync All button
	if ($canSync) {
		print '<div class="marginbottomonly">';
		print '<button type="button" id="btn_syncall" class="button" onclick="syncAll()">' . $langs->trans("DolipretixSyncAll") . '</button>';
		print ' <span id="syncall_result"></span>';
		print '</div>';
	}

	// Events table
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>' . $langs->trans('DolipretixEventName') . '</th>';
	print '<th>' . $langs->trans('DolipretixProfile') . '</th>';
	print '<th>' . $langs->trans('DolipretixAssociatedTag') . '</th>';
	print '<th>' . $langs->trans('DolipretixLastSync') . '</th>';
	if ($canSync) {
		print '<th class="center">' . $langs->trans('Action') . '</th>';
	}
	print '<th>' . $langs->trans('Result') . '</th>';
	print '</tr>';

	foreach ($events as $slug => $eventData) {
		$lastSync = '';
		if ($eventData['global'] !== null && !empty($eventData['global']->last_sync)) {
			$lastSync = dol_print_date($db->jdate($eventData['global']->last_sync), 'dayhour');
		}
		if (empty($lastSync)) {
			foreach ($eventData['items'] as $itemObj) {
				if (!empty($itemObj->last_sync)) {
					$lastSync = dol_print_date($db->jdate($itemObj->last_sync), 'dayhour');
					break;
				}
			}
		}
		if (empty($lastSync)) {
			$lastSync = '-';
		}

		// Event row
		print '<tr class="liste_titre" id="row_' . dol_escape_htmltag($slug) . '">';
		print '<td>' . dol_escape_htmltag($eventData['name']) . ' <span class="opacitymedium">(' . dol_escape_htmltag($slug) . ')</span></td>';
		print '<td>' . $langs->trans('DolipretixAllProfiles') . '</td>';
		print '<td>' . ($eventData['global'] !== null ? dol_escape_htmltag($eventData['global']->category_label) : '-') . '</td>';
		print '<td class="lastsync">' . $lastSync . '</td>';

		if ($canSync) {
			print '<td class="center">';
			print '<button type="button" class="button sync-btn" onclick="syncEvent(\'' . dol_escape_js($slug) . '\')">' . $langs->trans("DolipretixSyncEvent") . '</button>';
			print '</td>';
		}

		print '<td class="sync-result"></td>';
		print '</tr>';

		// Item sub-rows
		foreach ($eventData['items'] as $itemObj) {
			print '<tr class="oddeven">';
			print '<td>&nbsp;&nbsp;&nbsp;&nbsp;|__ ' . dol_escape_htmltag($itemObj->pretix_item_name) . '</td>';
			print '<td class="opacitymedium">#' . ((int) $itemObj->pretix_item_id) . '</td>';
			print '<td>' . dol_escape_htmltag($itemObj->category_label) . '</td>';
			print '<td></td>';
			if ($canSync) {
				print '<td></td>';
			}
			print '<td></td>';
			print '</tr>';
		}
	}

	print '</table>';
}

// JavaScript
if ($canSync) {
	$ajaxUrl = dol_buildpath("/dolipretix/ajax/sync.php", 1);
	$csrfToken = newToken();

	print '<script type="text/javascript">
function syncEvent(slug) {
	var row = $("#row_" + slug.replace(/[^a-zA-Z0-9_-]/g, "\\\\$&"));
	row.find(".sync-result").html(\'<i class="fa fa-spinner fa-spin"></i> ' . dol_escape_js($langs->trans("DolipretixSyncRunning")) . '\');
	row.find(".sync-btn").prop("disabled", true);
	$.ajax({
		url: "' . $ajaxUrl . '",
		method: "POST",
		data: { action: "sync", event_slug: slug, token: "' . $csrfToken . '" },
		dataType: "json",
		success: function(response) {
			if (response.success) {
				var d = response.data;
				var msg = "' . dol_escape_js($langs->trans("DolipretixSyncDone")) . ': ";
				msg += d.created + " ' . dol_escape_js($langs->trans("DolipretixCreated", "")) . ', ";
				msg += d.updated + " ' . dol_escape_js($langs->trans("DolipretixUpdated", "")) . ', ";
				msg += d.removed + " ' . dol_escape_js($langs->trans("DolipretixRemoved", "")) . ', ";
				msg += d.errors + " ' . dol_escape_js($langs->trans("DolipretixErrors", "")) . '";
				row.find(".sync-result").html(\'<span class="ok">\' + msg + \'</span>\');
			} else {
				row.find(".sync-result").html(\'<span class="error">\' + response.message + \'</span>\');
			}
		},
		error: function() {
			row.find(".sync-result").html(\'<span class="error">Request failed</span>\');
		},
		complete: function() { row.find(".sync-btn").prop("disabled", false); }
	});
}

function syncAll() {
	$(".sync-result").html(\'<i class="fa fa-spinner fa-spin"></i> ' . dol_escape_js($langs->trans("DolipretixSyncRunning")) . '\');
	$(".sync-btn, #btn_syncall").prop("disabled", true);
	$.ajax({
		url: "' . $ajaxUrl . '",
		method: "POST",
		data: { action: "syncall", token: "' . $csrfToken . '" },
		dataType: "json",
		success: function(response) {
			location.reload();
		},
		error: function() {
			$(".sync-result").html(\'<span class="error">Request failed</span>\');
			$(".sync-btn, #btn_syncall").prop("disabled", false);
		}
	});
}
</script>';
}

llxFooter();
$db->close();
