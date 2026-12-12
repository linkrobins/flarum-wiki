<?php

/*
 * This file is part of linkrobins/wiki.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace LinkRobins\Wiki\Tests\integration\forum;

use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The "Show the author and last edit on articles" setting. On by default; the
 * frontend reads it from the forum payload.
 */
class ShowBylineSettingTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $this->extension('linkrobins-wiki');
    }

    private function showByline(): mixed
    {
        $response = $this->send($this->request('GET', '/api/forum'));
        $this->assertEquals(200, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true)['data']['attributes']['linkrobinsWikiShowByline'] ?? null;
    }

    #[Test]
    public function the_byline_is_shown_by_default(): void
    {
        $this->assertTrue($this->showByline());
    }

    #[Test]
    public function the_byline_can_be_turned_off(): void
    {
        $this->setting('linkrobins-wiki.show_byline', '0');

        $this->assertFalse($this->showByline());
    }
}
