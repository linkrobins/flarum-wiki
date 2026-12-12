<?php

/*
 * This file is part of linkrobins/wiki.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace LinkRobins\Wiki\Tests\integration\forum;

use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * The "Table of contents position" setting. Right by default, which is what
 * earlier releases did; the frontend reads it from the forum payload.
 */
class TocPositionSettingTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $this->extension('linkrobins-wiki');
    }

    private function tocPosition(): mixed
    {
        $response = $this->send($this->request('GET', '/api'));
        $this->assertEquals(200, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true)['data']['attributes']['linkrobinsWikiTocPosition'] ?? null;
    }

    #[Test]
    public function the_position_is_right_by_default(): void
    {
        $this->assertSame('right', $this->tocPosition());
    }

    public static function validPositions(): array
    {
        return [['right'], ['left'], ['off']];
    }

    #[Test]
    #[DataProvider('validPositions')]
    public function a_stored_position_is_sent_as_is(string $position): void
    {
        $this->setting('linkrobins-wiki.toc_position', $position);

        $this->assertSame($position, $this->tocPosition());
    }

    public static function invalidPositions(): array
    {
        return [[''], ['top'], ['LEFT'], ['1']];
    }

    #[Test]
    #[DataProvider('invalidPositions')]
    public function an_invalid_stored_value_falls_back_to_right(string $stored): void
    {
        $this->setting('linkrobins-wiki.toc_position', $stored);

        $this->assertSame('right', $this->tocPosition());
    }
}
