<?php

/*
 * This file is part of linkrobins/wiki.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace LinkRobins\Wiki\Tests\integration\migrations;

use Carbon\Carbon;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * A forum that dropped linkrobins_wiki_comments (while keeping the original
 * create migration recorded as run) gets the table back, and a forum that
 * still has it keeps its comments.
 */
class RestoreCommentsTableTest extends TestCase
{
    private const TABLE = 'linkrobins_wiki_comments';

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('linkrobins-wiki');
        $this->prepareDatabase([]);
    }

    /**
     * @return array{up: callable, down: callable}
     */
    private function migration(): array
    {
        return require __DIR__ . '/../../../migrations/2026_12_12_000001_restore_wiki_comments_table_if_missing.php';
    }

    private function schema(): \Illuminate\Database\Schema\Builder
    {
        return $this->database()->getSchemaBuilder();
    }

    #[Test]
    public function it_creates_the_table_when_it_is_missing(): void
    {
        $this->schema()->dropIfExists(self::TABLE);
        $this->assertFalse($this->schema()->hasTable(self::TABLE));

        try {
            $this->migration()['up']($this->schema());

            $this->assertTrue($this->schema()->hasTable(self::TABLE));
            foreach (['id', 'article_id', 'user_id', 'content', 'deleted_at', 'created_at', 'updated_at'] as $column) {
                $this->assertTrue($this->schema()->hasColumn(self::TABLE, $column), "Missing column $column");
            }
        } finally {
            // Leave the shared test database as other tests expect it.
            $this->migration()['up']($this->schema());
        }
    }

    #[Test]
    public function it_leaves_an_existing_table_and_its_comments_alone(): void
    {
        $now = Carbon::now();
        $this->database()->table('linkrobins_wiki_articles')->insert([
            'id' => 1, 'title' => 'Article', 'content' => '<t><p>Body.</p></t>', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->database()->table(self::TABLE)->insert([
            'id' => 1, 'article_id' => 1, 'content' => '<t>Kept.</t>', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->migration()['up']($this->schema());
        $this->migration()['up']($this->schema());

        $this->assertEquals(1, $this->database()->table(self::TABLE)->count());
    }

    #[Test]
    public function down_never_drops_the_table(): void
    {
        $this->migration()['down']($this->schema());

        $this->assertTrue($this->schema()->hasTable(self::TABLE));
    }
}
