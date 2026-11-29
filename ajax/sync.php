<?php
/* Copyright (C) 2026 Opendsi <contact@open-dsi.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    dolipretix/ajax/sync.php
 * \ingroup dolipretix
 * \brief   AJAX endpoint to run Pretix contact synchronization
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

dol_include_once('/dolipretix/lib/dolipretix.lib.php');
dol_include_once('/dolipretix/class/pretixsync.class.php');

header('Content-Type: application/json');

$langs->load("dolipretix@dolipretix");

// Check CSRF token
if (GETPOST('token', 'alpha') !== currentToken()) {
	print json_encode(array('success' => false, 'message' => 'Invalid CSRF token'));
	exit;
}

// Check permission
if (!$user->hasRight('dolipretix', 'sync')) {
	print json_encode(array('success' => false, 'message' => 'Permission denied'));
	exit;
}

$action = GETPOST('action', 'alpha');
$eventSlug = GETPOST('event_slug', 'alpha');

$sync = new PretixSync($db, $user);

if ($action == 'sync' && !empty($eventSlug)) {
	// Sync single event — load global category + item categories
	$sql = "SELECT pretix_item_id, fk_category FROM " . $db->prefix() . "dolipretix_events";
	$sql .= " WHERE pretix_event_slug = '" . $db->escape($eventSlug) . "'";
	$resql = $db->query($sql);
	if ($resql && $db->num_rows($resql) > 0) {
		$categoryId = 0;
		$itemCategories = array();
		while ($obj = $db->fetch_object($resql)) {
			if (is_null($obj->pretix_item_id)) {
				$categoryId = (int) $obj->fk_category;
			} else {
				$itemCategories[(int) $obj->pretix_item_id] = (int) $obj->fk_category;
			}
		}
		$result = $sync->syncEvent($eventSlug, $categoryId, $itemCategories);
		print json_encode(array('success' => true, 'data' => $result));
	} else {
		print json_encode(array('success' => false, 'message' => 'Event not found'));
	}
} elseif ($action == 'syncall') {
	// Sync all events
	$ret = $sync->syncAll();
	print json_encode(array('success' => ($ret == 0), 'return_code' => $ret));
} else {
	print json_encode(array('success' => false, 'message' => 'Invalid action'));
}
