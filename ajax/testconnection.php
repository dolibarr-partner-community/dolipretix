<?php
/* Copyright (C) 2026 Opendsi <contact@open-dsi.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    dolipretix/ajax/testconnection.php
 * \ingroup dolipretix
 * \brief   AJAX endpoint to test Pretix API connection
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

require_once DOL_DOCUMENT_ROOT . '/core/lib/security.lib.php';
dol_include_once('/dolipretix/lib/dolipretix.lib.php');
dol_include_once('/dolipretix/class/pretixapi.class.php');

header('Content-Type: application/json');

$langs->load("dolipretix@dolipretix");

// Check CSRF token
if (GETPOST('token', 'alpha') !== currentToken()) {
	print json_encode(array('success' => false, 'message' => 'Invalid CSRF token'));
	exit;
}

// Check permission
if (!$user->admin) {
	print json_encode(array('success' => false, 'message' => 'Permission denied'));
	exit;
}

$url = getDolGlobalString('DOLIPRETIX_PRETIX_URL');
$tokenEncrypted = getDolGlobalString('DOLIPRETIX_PRETIX_TOKEN');
$organizer = getDolGlobalString('DOLIPRETIX_PRETIX_ORGANIZER');

if (empty($url) || empty($tokenEncrypted) || empty($organizer)) {
	print json_encode(array('success' => false, 'message' => $langs->trans('DolipretixApiNotConfigured')));
	exit;
}

$token = dolDecrypt($tokenEncrypted);
$api = new PretixApi($url, $token, $organizer);
$result = $api->getOrganizer();

if ($result !== false) {
	$name = isset($result['name']) ? $result['name'] : $organizer;
	print json_encode(array('success' => true, 'message' => $langs->trans('DolipretixConnectionOk', $name)));
} else {
	print json_encode(array('success' => false, 'message' => $langs->trans('DolipretixConnectionFailed', $api->error)));
}
