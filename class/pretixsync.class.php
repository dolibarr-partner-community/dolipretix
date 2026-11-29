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
 * \file    dolipretix/class/pretixsync.class.php
 * \ingroup dolipretix
 * \brief   Synchronization engine: Pretix orders -> Dolibarr contacts + tags
 */

require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';
require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/security.lib.php';
dol_include_once('/dolipretix/lib/dolipretix.lib.php');
dol_include_once('/dolipretix/class/pretixapi.class.php');

/**
 * Synchronization engine: Pretix orders -> Dolibarr contacts + tags
 */
class PretixSync
{
	/** @var DoliDB */
	private $db;
	/** @var User */
	private $user;
	/** @var string */
	public $error = '';
	/** @var string[] */
	public $errors = array();
	/** @var int Entity set by the scheduled job manager */
	public $entity;
	/** @var string Summary recorded by the scheduled job */
	public $output = '';

	/**
	 * Constructor
	 *
	 * The scheduled job manager instantiates the class with $db only:
	 * the user then defaults to the one running the scheduled jobs.
	 *
	 * @param DoliDB    $db    Database handler
	 * @param User|null $user  User object (null = current global user)
	 */
	public function __construct($db, $user = null)
	{
		$this->db = $db;
		$this->user = ($user !== null) ? $user : $GLOBALS['user'];
	}

	/**
	 * Synchronize contacts for a single event
	 *
	 * @param string $eventSlug       Pretix event slug
	 * @param int    $categoryId      Dolibarr category ID for global event tag (0 = no global tag)
	 * @param array  $itemCategories  Associative array [pretix_item_id => fk_category] for profile tags
	 * @return array                  ['created'=>int, 'updated'=>int, 'removed'=>int, 'errors'=>int, 'messages'=>array]
	 */
	public function syncEvent($eventSlug, $categoryId, $itemCategories = array())
	{
		global $langs;
		$langs->load("dolipretix@dolipretix");

		$result = array('created' => 0, 'updated' => 0, 'removed' => 0, 'errors' => 0, 'messages' => array());

		$api = $this->getPretixApi();
		if ($api === false) {
			$result['errors']++;
			$result['messages'][] = $langs->trans('DolipretixApiNotConfigured');
			return $result;
		}

		// Validate global category if provided
		$globalCategory = null;
		if (!empty($categoryId)) {
			$globalCategory = new Categorie($this->db);
			if ($globalCategory->fetch($categoryId) <= 0) {
				$result['errors']++;
				$result['messages'][] = 'Category ID ' . $categoryId . ' not found';
				return $result;
			}
		}

		// Validate and load item categories
		$itemCategoryObjects = array();
		foreach ($itemCategories as $itemId => $catId) {
			if (!empty($catId)) {
				$cat = new Categorie($this->db);
				if ($cat->fetch($catId) > 0) {
					$itemCategoryObjects[(int) $itemId] = $cat;
				}
			}
		}

		// Step 1: Paid orders — create/update contacts + add tags
		$paidOrders = $api->getOrders($eventSlug, 'p');
		foreach ($paidOrders as $order) {
			$this->processOrder($order, $globalCategory, $categoryId, $itemCategoryObjects, $result);
		}

		// Build set of emails with at least one paid order (to avoid removing tags for contacts who also have a paid order)
		$paidEmails = array();
		foreach ($paidOrders as $order) {
			$email = isset($order['email']) ? trim($order['email']) : '';
			if (!empty($email)) {
				$paidEmails[strtolower($email)] = true;
			}
		}

		// Step 2: Cancelled orders — remove tags (only if no other paid order exists)
		$cancelledOrders = $api->getOrders($eventSlug, 'c');
		foreach ($cancelledOrders as $order) {
			$email = isset($order['email']) ? trim($order['email']) : '';
			if (empty($email)) {
				continue;
			}

			// Skip if this contact also has a paid order for the same event
			if (isset($paidEmails[strtolower($email)])) {
				continue;
			}

			$contactId = $this->findContactByEmail($email);
			if ($contactId > 0) {
				$contact = new Contact($this->db);
				$contact->fetch($contactId);

				// Remove global tag
				if ($globalCategory !== null && $this->contactHasCategory($contact->id, $categoryId)) {
					$globalCategory->del_type($contact, Categorie::TYPE_CONTACT);
					$result['removed']++;
				}

				// Remove item tags based on order positions
				if (!empty($order['positions']) && is_array($order['positions'])) {
					foreach ($order['positions'] as $position) {
						$posItemId = isset($position['item']) ? (int) $position['item'] : 0;
						if ($posItemId > 0 && isset($itemCategoryObjects[$posItemId])) {
							$itemCatId = (int) $itemCategoryObjects[$posItemId]->id;
							if ($this->contactHasCategory($contact->id, $itemCatId)) {
								$itemCategoryObjects[$posItemId]->del_type($contact, Categorie::TYPE_CONTACT);
								$result['removed']++;
							}
						}
					}
				}
			}
		}

		// Update last_sync timestamp for all lines of this event
		$sql = "UPDATE " . $this->db->prefix() . "dolipretix_events SET last_sync = '" . $this->db->idate(dol_now()) . "'";
		$sql .= " WHERE pretix_event_slug = '" . $this->db->escape($eventSlug) . "'";
		$this->db->query($sql);

		return $result;
	}

	/**
	 * Synchronize all configured event/tag associations.
	 * Called by CRON job.
	 *
	 * @return int  0 on success, -1 on error
	 */
	public function syncAll()
	{
		global $langs;
		$langs->load("dolipretix@dolipretix");

		// Load all lines grouped by event slug
		$sql = "SELECT pretix_event_slug, pretix_item_id, fk_category";
		$sql .= " FROM " . $this->db->prefix() . "dolipretix_events ORDER BY pretix_event_slug, pretix_item_id";
		$resql = $this->db->query($sql);

		if (!$resql) {
			$this->error = $this->db->lasterror();
			return -1;
		}

		// Group by event: global category + item categories
		$events = array();
		while ($obj = $this->db->fetch_object($resql)) {
			$slug = $obj->pretix_event_slug;
			if (!isset($events[$slug])) {
				$events[$slug] = array('categoryId' => 0, 'itemCategories' => array());
			}
			if (is_null($obj->pretix_item_id)) {
				$events[$slug]['categoryId'] = (int) $obj->fk_category;
			} else {
				$events[$slug]['itemCategories'][(int) $obj->pretix_item_id] = (int) $obj->fk_category;
			}
		}

		$totalErrors = 0;
		$errorMessages = array();
		$totals = array('created' => 0, 'updated' => 0, 'removed' => 0);

		foreach ($events as $slug => $eventData) {
			$result = $this->syncEvent($slug, $eventData['categoryId'], $eventData['itemCategories']);
			$totalErrors += $result['errors'];
			foreach ($totals as $key => $count) {
				$totals[$key] = $count + $result[$key];
			}
			if (!empty($result['messages'])) {
				$errorMessages = array_merge($errorMessages, $result['messages']);
			}
		}

		$this->output = $langs->transnoentities('DolipretixCreated', $totals['created']) . ', ';
		$this->output .= $langs->transnoentities('DolipretixUpdated', $totals['updated']) . ', ';
		$this->output .= $langs->transnoentities('DolipretixRemoved', $totals['removed']);

		if ($totalErrors > 0) {
			// Messages are translated for HTML: decode them for the job result, stored as plain text
			foreach ($errorMessages as $message) {
				$this->errors[] = dol_html_entity_decode($message, ENT_QUOTES);
			}
			$this->error = $this->errors[0];
			$this->sendErrorNotification($errorMessages);
		}

		return $totalErrors > 0 ? -1 : 0;
	}

	/**
	 * Process a single paid order: create/update contact and add tags
	 *
	 * @param array          $order                Pretix order data
	 * @param Categorie|null $globalCategory       Global category object (null = no global tag)
	 * @param int            $globalCategoryId     Global category ID
	 * @param array          $itemCategoryObjects  [pretix_item_id => Categorie] for profile tags
	 * @param array          $result               Result counters (modified by reference)
	 * @return void
	 */
	private function processOrder($order, $globalCategory, $globalCategoryId, $itemCategoryObjects, &$result)
	{
		global $langs;

		$email = isset($order['email']) ? trim($order['email']) : '';
		if (empty($email)) {
			$result['errors']++;
			$result['messages'][] = $langs->trans('DolipretixNoEmail', isset($order['code']) ? $order['code'] : '?');
			return;
		}

		$invoiceAddress = isset($order['invoice_address']) ? $order['invoice_address'] : array();
		$nameParts = isset($invoiceAddress['name_parts']) ? $invoiceAddress['name_parts'] : array();
		$firstname = isset($nameParts['given_name']) ? $nameParts['given_name'] : '';
		$lastname = isset($nameParts['family_name']) ? $nameParts['family_name'] : '';
		// Fallback: if no given_name/family_name, try full_name
		if (empty($firstname) && empty($lastname) && !empty($nameParts['full_name'])) {
			$parts = explode(' ', $nameParts['full_name'], 2);
			$firstname = $parts[0];
			$lastname = isset($parts[1]) ? $parts[1] : '';
		}
		$phone = isset($order['phone']) ? $order['phone'] : '';

		// Company comes from the first position (attendee level), not invoice_address
		$company = '';
		if (!empty($order['positions']) && is_array($order['positions'])) {
			$firstPosition = $order['positions'][0];
			$company = isset($firstPosition['company']) ? $firstPosition['company'] : '';
		}
		// Fallback to invoice_address company
		if (empty($company)) {
			$company = isset($invoiceAddress['company']) ? $invoiceAddress['company'] : '';
		}

		$contactId = $this->findContactByEmail($email);

		if ($contactId > 0) {
			$contact = new Contact($this->db);
			$contact->fetch($contactId);
			$contact->fetch_optionals();
			$changed = false;

			if (!empty($firstname) && $contact->firstname != $firstname) {
				$contact->firstname = $firstname;
				$changed = true;
			}
			if (!empty($lastname) && $contact->lastname != $lastname) {
				$contact->lastname = $lastname;
				$changed = true;
			}
			if (!empty($phone) && $contact->phone_pro != $phone) {
				$contact->phone_pro = $phone;
				$changed = true;
			}

			if ($changed) {
				$contact->update($contact->id, $this->user);
			}

			$contact->array_options['options_pretix_company'] = $company;
			$contact->insertExtraFields();

			$result['updated']++;
		} else {
			$contact = new Contact($this->db);
			$contact->firstname = $firstname;
			$contact->lastname = !empty($lastname) ? $lastname : '(inconnu)';
			$contact->email = $email;
			$contact->phone_pro = $phone;
			$contact->socid = 0;
			$contact->array_options['options_pretix_company'] = $company;

			$newId = $contact->create($this->user);
			if ($newId > 0) {
				$result['created']++;
			} else {
				$result['errors']++;
				$result['messages'][] = 'Failed to create contact for ' . $email . ': ' . $contact->error;
				return;
			}
		}

		// Add global tag if configured and not already present
		if ($globalCategory !== null && !$this->contactHasCategory($contact->id, $globalCategoryId)) {
			$globalCategory->add_type($contact, Categorie::TYPE_CONTACT);
		}

		// Add item tags based on order positions
		if (!empty($order['positions']) && is_array($order['positions']) && !empty($itemCategoryObjects)) {
			foreach ($order['positions'] as $position) {
				$posItemId = isset($position['item']) ? (int) $position['item'] : 0;
				if ($posItemId > 0 && isset($itemCategoryObjects[$posItemId])) {
					$itemCatObj = $itemCategoryObjects[$posItemId];
					if (!$this->contactHasCategory($contact->id, (int) $itemCatObj->id)) {
						$itemCatObj->add_type($contact, Categorie::TYPE_CONTACT);
					}
				}
			}
		}
	}

	/**
	 * Check if a contact already has a specific category
	 *
	 * @param int $contactId  Contact ID
	 * @param int $categoryId Category ID
	 * @return bool
	 */
	private function contactHasCategory($contactId, $categoryId)
	{
		$sql = "SELECT COUNT(*) as nb FROM " . $this->db->prefix() . "categorie_contact";
		$sql .= " WHERE fk_socpeople = " . ((int) $contactId);
		$sql .= " AND fk_categorie = " . ((int) $categoryId);

		$resql = $this->db->query($sql);
		if ($resql) {
			$obj = $this->db->fetch_object($resql);
			return ($obj->nb > 0);
		}
		return false;
	}

	/**
	 * Find a contact ID by email address
	 *
	 * @param string $email  Email address
	 * @return int           Contact ID or 0 if not found
	 */
	private function findContactByEmail($email)
	{
		$sql = "SELECT rowid FROM " . $this->db->prefix() . "socpeople";
		$sql .= " WHERE email = '" . $this->db->escape($email) . "'";
		$sql .= " AND entity IN (" . getEntity('socpeople') . ")";
		$sql .= " LIMIT 1";

		$resql = $this->db->query($sql);
		if ($resql && $this->db->num_rows($resql) > 0) {
			$obj = $this->db->fetch_object($resql);
			return (int) $obj->rowid;
		}
		return 0;
	}

	/**
	 * Create a PretixApi instance from module configuration
	 *
	 * @return PretixApi|false  API instance or false if not configured
	 */
	private function getPretixApi()
	{
		$url = getDolGlobalString('DOLIPRETIX_PRETIX_URL');
		$tokenEncrypted = getDolGlobalString('DOLIPRETIX_PRETIX_TOKEN');
		$organizer = getDolGlobalString('DOLIPRETIX_PRETIX_ORGANIZER');

		if (empty($url) || empty($tokenEncrypted) || empty($organizer)) {
			return false;
		}

		$token = dolDecrypt($tokenEncrypted);

		return new PretixApi($url, $token, $organizer);
	}

	/**
	 * Send error notification email to configured admin
	 *
	 * @param array $messages  Error messages
	 * @return void
	 */
	private function sendErrorNotification($messages)
	{
		global $langs;

		$notifyEmail = getDolGlobalString('DOLIPRETIX_NOTIFY_EMAIL');
		if (empty($notifyEmail)) {
			return;
		}

		include_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';

		$subject = $langs->trans('DolipretixErrorNotifSubject');
		$body = $langs->trans('DolipretixErrorNotifBody', implode("\n", $messages));

		$mail = new CMailFile(
			$subject,
			$notifyEmail,
			getDolGlobalString('MAIN_MAIL_EMAIL_FROM', 'noreply@example.com'),
			$body
		);
		$mail->sendfile();
	}
}
