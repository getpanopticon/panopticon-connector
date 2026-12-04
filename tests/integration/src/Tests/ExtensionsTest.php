<?php
/*
 * @package   panopticon
 * @copyright Copyright (c)2023-2026 Nikolaos Dionysopoulos / Akeeba Ltd
 * @license   https://www.gnu.org/licenses/agpl-3.0.txt GNU Affero General Public License, version 3 or later
 */

namespace Akeeba\Panopticon\Tests\Integration\Tests;

use Akeeba\Panopticon\Tests\Integration\AbstractApiTestCase;
use Akeeba\Panopticon\Tests\Integration\SiteFixtures;

/**
 * Exercises the "extensions" JSON:API list/item endpoints with a valid token.
 */
class ExtensionsTest extends AbstractApiTestCase
{
	public function testListExtensionsReturnsAJsonApiCollection(): void
	{
		$response = $this->api('GET', 'v1/panopticon/extensions');

		$this->assertJsonApiSuccess($response);
		$this->assertArrayHasKey('data', $response['json'], 'Missing "data" member: ' . $response['raw']);
		$this->assertIsArray($response['json']['data']);
		$this->assertNotEmpty($response['json']['data'], 'Expected at least one installed extension.');
	}

	public function testGetExtensionByElementResolvesTrackedExtension(): void
	{
		// The connector only lists/resolves extensions it tracks for updates. Core
		// extensions such as com_content have no update site and are (correctly) not
		// resolvable here, so we resolve the connector's own package element, which is
		// always installed and tracked. This exercises the same element -> id -> item
		// resolution path as any other tracked extension.
		$response = $this->api('GET', 'v1/panopticon/extension/pkg_panopticon');

		$this->assertJsonApiSuccess($response);
		$this->assertArrayHasKey('data', $response['json'], 'Missing "data" member: ' . $response['raw']);

		$data = $response['json']['data'];

		$this->assertIsArray($data);
		$this->assertArrayHasKey('attributes', $data, 'Missing data.attributes: ' . $response['raw']);
		$this->assertSame(
			'pkg_panopticon',
			$data['attributes']['element'] ?? null,
			'Resolved the wrong extension: ' . $response['raw']
		);
	}

	/**
	 * Joomla! 5.4.9+ and 6.2+ store the security level of an update in `#__updates.security`.
	 *
	 * NULL (not a security release) must stay distinct from 0 (security release, level None).
	 */
	public function testSecurityLevelIsReportedWhenTheColumnExists(): void
	{
		if (!SiteFixtures::updatesHasSecurityColumn())
		{
			$this->markTestSkipped('This Joomla! version has no #__updates.security column.');
		}

		$eid = SiteFixtures::extensionId('pkg_panopticon');

		try
		{
			foreach ([3, 0, null] as $level)
			{
				SiteFixtures::deleteUpdates($eid);
				SiteFixtures::insertUpdate($eid, $level);

				$response = $this->api('GET', 'v1/panopticon/extension/pkg_panopticon');

				$this->assertJsonApiSuccess($response);

				$attributes = $response['json']['data']['attributes'] ?? [];

				$this->assertSame('99.0.0', $attributes['new_version'] ?? null, 'Update row not picked up: ' . $response['raw']);
				$this->assertArrayHasKey('security', $attributes, 'Missing security attribute: ' . $response['raw']);
				$this->assertSame($level, $attributes['security'], 'Wrong security level: ' . $response['raw']);
			}

			// The list endpoint must report it too.
			SiteFixtures::deleteUpdates($eid);
			SiteFixtures::insertUpdate($eid, 0);

			$response = $this->api('GET', 'v1/panopticon/extensions');

			$this->assertJsonApiSuccess($response);

			$found = false;

			foreach ($response['json']['data'] as $item)
			{
				if (($item['attributes']['element'] ?? null) === 'pkg_panopticon')
				{
					$found = true;
					$this->assertSame(0, $item['attributes']['security'] ?? 'missing');
				}
			}

			$this->assertTrue($found, 'pkg_panopticon not in the extensions list.');
		}
		finally
		{
			SiteFixtures::deleteUpdates($eid);
		}
	}

	/**
	 * Without the column the attribute is still present, and null.
	 *
	 * On Joomla! versions which have the column we drop it for the duration of the test, then put it back. The test
	 * site is disposable, and a new PHP process serves each API request, so nothing is cached across requests.
	 */
	public function testSecurityLevelIsNullWhenTheColumnIsMissing(): void
	{
		$hadColumn = SiteFixtures::updatesHasSecurityColumn();
		$eid       = SiteFixtures::extensionId('pkg_panopticon');

		try
		{
			SiteFixtures::dropUpdatesSecurityColumn();
			$this->assertFalse(SiteFixtures::updatesHasSecurityColumn(), 'Could not drop the security column.');

			SiteFixtures::insertUpdate($eid, null);

			$response = $this->api('GET', 'v1/panopticon/extension/pkg_panopticon');

			$this->assertJsonApiSuccess($response);

			$attributes = $response['json']['data']['attributes'] ?? [];

			$this->assertSame('99.0.0', $attributes['new_version'] ?? null, 'Update row not picked up: ' . $response['raw']);
			$this->assertArrayHasKey('security', $attributes, 'Missing security attribute: ' . $response['raw']);
			$this->assertNull($attributes['security']);

			$response = $this->api('GET', 'v1/panopticon/extensions');

			$this->assertJsonApiSuccess($response);
		}
		finally
		{
			SiteFixtures::deleteUpdates($eid);

			if ($hadColumn)
			{
				SiteFixtures::restoreUpdatesSecurityColumn();
			}
		}
	}
}
