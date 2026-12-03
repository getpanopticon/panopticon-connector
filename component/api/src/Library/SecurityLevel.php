<?php
/*
 * @package   panopticon
 * @copyright Copyright (c)2023-2026 Nikolaos Dionysopoulos / Akeeba Ltd
 * @license   https://www.gnu.org/licenses/agpl-3.0.txt GNU Affero General Public License, version 3 or later
 */

namespace Akeeba\Component\Panopticon\Api\Library;

defined('_JEXEC') || die;

/**
 * Helper for the security level of an extension update (`#__updates.security`, Joomla! 5.4.9+ and 6.2+).
 *
 * NULL means "not a security release / no information". 0 means "security release, level None". Never confuse them.
 *
 * @since   1.2.2
 */
class SecurityLevel
{
	/**
	 * Normalises a database value to an integer 0 to 4, or NULL.
	 *
	 * @param   mixed  $value  The raw value, e.g. NULL, '', '0', 3, '4'.
	 *
	 * @return  int|null  NULL for NULL, empty strings, non-integer or out-of-range values.
	 * @since   1.2.2
	 */
	public static function normalise(mixed $value): ?int
	{
		if (is_int($value))
		{
			return $value >= 0 && $value <= 4 ? $value : null;
		}

		if (!is_string($value) || !preg_match('/^\s*[+-]?\d+\s*$/', $value))
		{
			return null;
		}

		$int = (int) trim($value);

		return $int >= 0 && $int <= 4 ? $int : null;
	}
}
