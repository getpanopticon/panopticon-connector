<?php
/*
 * @package   panopticon
 * @copyright Copyright (c)2023-2026 Nikolaos Dionysopoulos / Akeeba Ltd
 * @license   https://www.gnu.org/licenses/agpl-3.0.txt GNU Affero General Public License, version 3 or later
 */

namespace Akeeba\Component\Panopticon\Api\Library;

defined('_JEXEC') || die;

/**
 * Helper methods to detect and describe the stability of a version string.
 *
 * Extracted from CoreModel so it can be tested (and reused) without depending on the Joomla update model machinery.
 *
 * @since   2.0.0
 */
class VersionStability
{
	/**
	 * The Semantic Versioning 2.0.0 regular expression published at semver.org.
	 *
	 * It replaces the z4kn4fein/php-semver library, which only this class used. That library's versions which still
	 * support PHP 7.2 declare implicitly nullable parameters, so PHP 8.4 and later raise deprecation notices as soon as
	 * it is loaded; displayed notices corrupt the API's JSON output.
	 */
	private const SEMVER_REGEX = '/^(?P<major>0|[1-9]\d*)\.(?P<minor>0|[1-9]\d*)\.(?P<patch>0|[1-9]\d*)'
	. '(?:-(?P<prerelease>(?:0|[1-9]\d*|\d*[a-zA-Z-][0-9a-zA-Z-]*)(?:\.(?:0|[1-9]\d*|\d*[a-zA-Z-][0-9a-zA-Z-]*))*))?'
	. '(?:\+(?P<buildmetadata>[0-9a-zA-Z-]+(?:\.[0-9a-zA-Z-]+)*))?$/';

	/**
	 * Detects the stability of a version string, e.g. "1.2.3-beta1" => "beta".
	 *
	 * @param   string  $versionString  The version string to parse, e.g. "1.2.3-beta1".
	 *
	 * @return  string  One of stable, alpha, beta, rc, dev.
	 * @throws  \InvalidArgumentException  When the string is not a valid Semantic Versioning 2.0.0 version.
	 * @since   2.0.0
	 */
	public static function detectStability(string $versionString): string
	{
		$versionString = trim($versionString);

		if ($versionString === '' || !preg_match(self::SEMVER_REGEX, $versionString, $matches))
		{
			throw new \InvalidArgumentException(sprintf('Invalid version: %s', $versionString));
		}

		$tag = strtolower($matches['prerelease'] ?? '');

		if ($tag === '')
		{
			return 'stable';
		}

		if (strpos($tag, 'alpha') === 0)
		{
			return 'alpha';
		}

		if (strpos($tag, 'beta') === 0)
		{
			return 'beta';
		}

		if (strpos($tag, 'rc') === 0)
		{
			return 'rc';
		}

		return 'dev';
	}

	/**
	 * Converts a numeric stability level (as used by Joomla's Updater class) to its string representation.
	 *
	 * @param   int  $stability  The numeric stability level: 0=dev, 1=alpha, 2=beta, 3=rc, 4=stable.
	 *
	 * @return  string
	 * @since   2.0.0
	 */
	public static function stabilityToString(int $stability): string
	{
		switch ($stability)
		{
			case 0:
				return "dev";

			case 1:
				return "alpha";

			case 2:
				return "beta";

			case 3:
				return "rc";

			case 4:
			default:
				return "stable";
		}
	}
}
