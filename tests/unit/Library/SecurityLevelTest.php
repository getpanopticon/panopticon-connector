<?php
/*
 * @package   panopticon
 * @copyright Copyright (c)2023-2026 Nikolaos Dionysopoulos / Akeeba Ltd
 * @license   https://www.gnu.org/licenses/agpl-3.0.txt GNU Affero General Public License, version 3 or later
 */

namespace Akeeba\Panopticon\Tests\Unit\Library;

use Akeeba\Component\Panopticon\Api\Library\SecurityLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SecurityLevelTest extends TestCase
{
	public static function normaliseProvider(): iterable
	{
		yield 'null' => [null, null];
		yield 'empty string' => ['', null];
		yield 'string zero is a real level' => ['0', 0];
		yield 'int zero is a real level' => [0, 0];
		yield 'string three' => ['3', 3];
		yield 'int four' => [4, 4];
		yield 'string five is out of range' => ['5', null];
		yield 'negative int' => [-1, null];
		yield 'non-numeric string' => ['abc', null];
		yield 'float string' => ['2.5', null];
		yield 'boolean false' => [false, null];
	}

	#[DataProvider('normaliseProvider')]
	public function testNormalise(mixed $input, ?int $expected): void
	{
		$this->assertSame($expected, SecurityLevel::normalise($input));
	}
}
