<?php
/* Copyright (C) 2026 Opendsi <contact@open-dsi.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    dolipretix/admin/events.php
 * \ingroup dolipretix
 * \brief   Dolipretix event/tag association configuration page with item profiles.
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
require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
dol_include_once('/dolipretix/lib/dolipretix.lib.php');
dol_include_once('/dolipretix/class/pretixapi.class.php');

$langs->loadLangs(array("admin", "dolipretix@dolipretix", "categories"));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');


/*
 * Actions
 */

if ($action == 'save') {
	if (GETPOST('token', 'alpha') !== currentToken()) {
		accessforbidden();
	}
	$eventSlug = GETPOST('event_slug', 'alpha');
	$eventName = GETPOST('event_name', 'alpha');
	$fkCategory = GETPOSTINT('fk_category');
	$itemIds = GETPOST('item_ids', 'array');
	$itemNames = GETPOST('item_names', 'array');
	$itemCategories = GETPOST('item_categories', 'array');

	$db->begin();

	// Delete all existing lines for this event
	$sql = "DELETE FROM " . $db->prefix() . "dolipretix_events WHERE pretix_event_slug = '" . $db->escape($eventSlug) . "'";
	$db->query($sql);

	// Insert global tag line (pretix_item_id = NULL) if a category is selected
	if (!empty($fkCategory)) {
		$sql = "INSERT INTO " . $db->prefix() . "dolipretix_events (pretix_event_slug, pretix_event_name, pretix_item_id, pretix_item_name, fk_category, date_creation, fk_user_creat)";
		$sql .= " VALUES ('" . $db->escape($eventSlug) . "', '" . $db->escape($eventName) . "', NULL, NULL, " . ((int) $fkCategory) . ", '" . $db->idate(dol_now()) . "', " . ((int) $user->id) . ")";
		$db->query($sql);
	}

	// Insert item tag lines
	if (is_array($itemIds)) {
		foreach ($itemIds as $k => $itemId) {
			$itemCat = isset($itemCategories[$k]) ? (int) $itemCategories[$k] : 0;
			if (!empty($itemCat)) {
				$itemName = isset($itemNames[$k]) ? $itemNames[$k] : '';
				$sql = "INSERT INTO " . $db->prefix() . "dolipretix_events (pretix_event_slug, pretix_event_name, pretix_item_id, pretix_item_name, fk_category, date_creation, fk_user_creat)";
				$sql .= " VALUES ('" . $db->escape($eventSlug) . "', '" . $db->escape($eventName) . "', " . ((int) $itemId) . ", '" . $db->escape($itemName) . "', " . ((int) $itemCat) . ", '" . $db->idate(dol_now()) . "', " . ((int) $user->id) . ")";
				$db->query($sql);
			}
		}
	}

	$db->commit();
	setEventMessages($langs->trans('DolipretixEventSaved'), null, 'mesgs');
}

if ($action == 'delete') {
	if (GETPOST('token', 'alpha') !== currentToken()) {
		accessforbidden();
	}
	$eventSlug = GETPOST('event_slug', 'alpha');
	$sql = "DELETE FROM " . $db->prefix() . "dolipretix_events WHERE pretix_event_slug = '" . $db->escape($eventSlug) . "'";
	$db->query($sql);
	setEventMessages($langs->trans('DolipretixEventDeleted'), null, 'mesgs');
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
print dol_get_fiche_head($head, 'events', $langs->trans($title), -1, "dolipretix@dolipretix");

// Load existing associations indexed by slug then by item_id
$associations = array();
$sql = "SELECT rowid, pretix_event_slug, pretix_event_name, pretix_item_id, pretix_item_name, fk_category, last_sync";
$sql .= " FROM " . $db->prefix() . "dolipretix_events ORDER BY pretix_event_slug, pretix_item_id";
$resql = $db->query($sql);
if ($resql) {
	while ($obj = $db->fetch_object($resql)) {
		$slug = $obj->pretix_event_slug;
		if (!isset($associations[$slug])) {
			$associations[$slug] = array('global' => null, 'items' => array());
		}
		if (is_null($obj->pretix_item_id)) {
			$associations[$slug]['global'] = $obj;
		} else {
			$associations[$slug]['items'][$obj->pretix_item_id] = $obj;
		}
	}
}

// Fetch events from Pretix API
$pretixEvents = array();
$apiError = '';
$url = getDolGlobalString('DOLIPRETIX_PRETIX_URL');
$tokenEncrypted = getDolGlobalString('DOLIPRETIX_PRETIX_TOKEN');
$organizer = getDolGlobalString('DOLIPRETIX_PRETIX_ORGANIZER');

$api = null;
if (!empty($url) && !empty($tokenEncrypted) && !empty($organizer)) {
	$token = dolDecrypt($tokenEncrypted);
	$api = new PretixApi($url, $token, $organizer);
	$pretixEvents = $api->getEvents();
	if (empty($pretixEvents) && !empty($api->error)) {
		$apiError = $api->error;
	}
} else {
	$apiError = $langs->trans('DolipretixApiNotConfigured');
}

if (!empty($apiError)) {
	print '<div class="warning">' . dol_escape_htmltag($apiError) . '</div><br>';
}

// Display events table
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>' . $langs->trans('DolipretixEventName') . '</th>';
print '<th>' . $langs->trans('DolipretixEventDate') . '</th>';
print '<th>' . $langs->trans('DolipretixProfile') . '</th>';
print '<th>' . $langs->trans('DolipretixAssociatedTag') . '</th>';
print '<th>' . $langs->trans('DolipretixLastSync') . '</th>';
print '<th class="center">' . $langs->trans('Action') . '</th>';
print '</tr>';

if (!empty($pretixEvents)) {
	foreach ($pretixEvents as $event) {
		$slug = $event['slug'];
		$name = '';
		if (isset($event['name'])) {
			if (is_array($event['name'])) {
				$name = isset($event['name']['fr']) ? $event['name']['fr'] : reset($event['name']);
			} else {
				$name = $event['name'];
			}
		}
		$dateFrom = isset($event['date_from']) ? dol_substr($event['date_from'], 0, 10) : '';

		// Existing data for this event
		$globalCategoryId = 0;
		$lastSync = '';
		if (isset($associations[$slug]['global']) && $associations[$slug]['global'] !== null) {
			$globalCategoryId = (int) $associations[$slug]['global']->fk_category;
			$lastSync = $associations[$slug]['global']->last_sync ? dol_print_date($db->jdate($associations[$slug]['global']->last_sync), 'dayhour') : '';
		}
		// Also check last_sync from item lines if no global line
		if (empty($lastSync) && isset($associations[$slug]['items'])) {
			foreach ($associations[$slug]['items'] as $itemAssoc) {
				if (!empty($itemAssoc->last_sync)) {
					$lastSync = dol_print_date($db->jdate($itemAssoc->last_sync), 'dayhour');
					break;
				}
			}
		}

		$hasAssociation = isset($associations[$slug]);

		// Fetch items for this event
		$items = array();
		if ($api !== null) {
			$items = $api->getItems($slug);
		}

		// Form wrapping the event + its items
		print '<form method="POST" action="' . $_SERVER["PHP_SELF"] . '">';
		print '<input type="hidden" name="token" value="' . newToken() . '">';
		print '<input type="hidden" name="action" value="save">';
		print '<input type="hidden" name="event_slug" value="' . dol_escape_htmltag($slug) . '">';
		print '<input type="hidden" name="event_name" value="' . dol_escape_htmltag($name) . '">';

		// Event row (blue background)
		print '<tr class="liste_titre">';

		// Event name
		print '<td>' . dol_escape_htmltag($name) . ' <span class="opacitymedium">(' . dol_escape_htmltag($slug) . ')</span></td>';

		// Date
		print '<td>' . dol_escape_htmltag($dateFrom) . '</td>';

		// Profile column: "All profiles"
		print '<td>' . $langs->trans('DolipretixAllProfiles') . '</td>';

		// Global tag selector
		print '<td>';
		print $form->select_all_categories(Categorie::TYPE_CONTACT, $globalCategoryId, 'fk_category', 64, 0, 0, 0, 'minwidth200', $langs->trans('DolipretixSelectTagOptional'));
		print '</td>';

		// Last sync
		print '<td>' . $lastSync . '</td>';

		// Actions
		print '<td class="center nowraponall">';
		print '<input type="submit" class="button button-save smallpaddingimp" value="' . $langs->trans("Save") . '">';
		if ($hasAssociation) {
			print ' <a class="button button-delete smallpaddingimp" href="' . $_SERVER["PHP_SELF"] . '?action=delete&token=' . newToken() . '&event_slug=' . urlencode($slug) . '">' . $langs->trans("Delete") . '</a>';
		}
		print '</td>';

		print '</tr>';

		// Item sub-rows
		foreach ($items as $idx => $item) {
			$itemId = (int) $item['id'];
			$itemName = '';
			if (isset($item['name'])) {
				if (is_array($item['name'])) {
					$itemName = isset($item['name']['fr']) ? $item['name']['fr'] : reset($item['name']);
				} else {
					$itemName = $item['name'];
				}
			}

			$itemCategoryId = 0;
			if (isset($associations[$slug]['items'][$itemId])) {
				$itemCategoryId = (int) $associations[$slug]['items'][$itemId]->fk_category;
			}

			print '<tr class="oddeven">';

			// Indented item name with hidden inputs inside the cell
			print '<td>';
			print '<input type="hidden" name="item_ids[]" value="' . $itemId . '">';
			print '<input type="hidden" name="item_names[]" value="' . dol_escape_htmltag($itemName) . '">';
			print '&nbsp;&nbsp;&nbsp;&nbsp;|__ ' . dol_escape_htmltag($itemName);
			print '</td>';

			// Empty date column
			print '<td></td>';

			// Pretix item ID
			print '<td class="opacitymedium">#' . $itemId . '</td>';

			// Item tag selector
			print '<td>';
			print $form->select_all_categories(Categorie::TYPE_CONTACT, $itemCategoryId, 'item_categories[' . $idx . ']', 64, 0, 0, 0, 'minwidth200', $langs->trans('DolipretixSelectTagOptional'));
			print '</td>';

			// Empty last sync
			print '<td></td>';

			// Empty action
			print '<td></td>';

			print '</tr>';
		}

		print '</form>';
	}
} else {
	print '<tr class="oddeven"><td colspan="6" class="opacitymedium">' . $langs->trans('DolipretixNoEvents') . '</td></tr>';
}

print '</table>';

print dol_get_fiche_end();

llxFooter();
$db->close();
