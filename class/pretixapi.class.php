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
 * \file    dolipretix/class/pretixapi.class.php
 * \ingroup dolipretix
 * \brief   HTTP client for Pretix REST API with pagination support
 */

/**
 * Client HTTP for Pretix REST API
 */
class PretixApi
{
	/** @var string */
	private $url;
	/** @var string */
	private $token;
	/** @var string */
	private $organizer;
	/** @var string */
	public $error = '';

	/**
	 * Constructor
	 *
	 * @param string $url       Base URL of Pretix instance (e.g. https://pretix.eu)
	 * @param string $token     API token (already decrypted)
	 * @param string $organizer Organizer slug
	 */
	public function __construct($url, $token, $organizer)
	{
		$this->url = rtrim($url, '/');
		$this->token = $token;
		$this->organizer = $organizer;
	}

	/**
	 * Test connection by fetching organizer info
	 *
	 * @return array|false  Organizer data or false on error
	 */
	public function getOrganizer()
	{
		return $this->callApi('/api/v1/organizers/' . urlencode($this->organizer) . '/');
	}

	/**
	 * Get all events for the organizer (handles pagination)
	 *
	 * @return array    List of all events
	 */
	public function getEvents()
	{
		return $this->callApiPaginated('/api/v1/organizers/' . urlencode($this->organizer) . '/events/');
	}

	/**
	 * Get all orders for an event (handles pagination)
	 *
	 * @param string $eventSlug Event slug
	 * @param string $status    Order status filter (default 'p' for paid)
	 * @return array            List of all orders
	 */
	public function getOrders($eventSlug, $status = 'p')
	{
		$path = '/api/v1/organizers/' . urlencode($this->organizer) . '/events/' . urlencode($eventSlug) . '/orders/?status=' . urlencode($status);
		return $this->callApiPaginated($path);
	}

	/**
	 * Get all items for an event (handles pagination)
	 *
	 * @param string $eventSlug Event slug
	 * @return array            List of all items
	 */
	public function getItems($eventSlug)
	{
		$path = '/api/v1/organizers/' . urlencode($this->organizer) . '/events/' . urlencode($eventSlug) . '/items/';
		return $this->callApiPaginated($path);
	}

	/**
	 * Call a single API endpoint
	 *
	 * @param string $path  API path (relative or absolute URL for pagination)
	 * @return array|false  Decoded JSON response or false on error
	 */
	private function callApi($path)
	{
		if (strpos($path, 'http') === 0) {
			$url = $path;
		} else {
			$url = $this->url . $path;
		}

		$ch = curl_init();
		curl_setopt_array($ch, array(
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTPHEADER => array(
				'Authorization: Token ' . $this->token,
				'Accept: application/json',
			),
			CURLOPT_SSL_VERIFYPEER => true,
		));

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		if ($response === false) {
			$this->error = 'HTTP request failed for ' . $url . ($curlError ? ' (' . $curlError . ')' : '');
			return false;
		}

		if ($httpCode < 200 || $httpCode >= 300) {
			$this->error = 'HTTP error ' . $httpCode . ' for ' . $url;
			return false;
		}

		$data = json_decode($response, true);
		if ($data === null) {
			$this->error = 'JSON decode error';
			return false;
		}

		return $data;
	}

	/**
	 * Call a paginated API endpoint, fetching all pages
	 *
	 * @param string $path  Initial API path
	 * @return array        All results merged from all pages
	 */
	private function callApiPaginated($path)
	{
		$allResults = array();
		$nextUrl = $path;

		while ($nextUrl !== null) {
			$data = $this->callApi($nextUrl);
			if ($data === false) {
				return $allResults;
			}

			if (isset($data['results']) && is_array($data['results'])) {
				$allResults = array_merge($allResults, $data['results']);
			}

			$nextUrl = isset($data['next']) ? $data['next'] : null;
		}

		return $allResults;
	}
}
