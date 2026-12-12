<?php

/*
 * This file is part of linkrobins/wiki.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace LinkRobins\Wiki\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Group\Group;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The "Allow comments on articles" setting (linkrobins-wiki.comments_enabled).
 * On by default, so a forum that never touches it sees no change; off hides
 * every comment surface while the stored comments stay put.
 */
class CommentsSettingTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('linkrobins-wiki');

        $now = Carbon::now();

        $this->prepareDatabase([
            'users' => [
                $this->normalUser(), // id 2
            ],
            'group_permission' => [
                ['permission' => 'lr-wiki.comment', 'group_id' => Group::MEMBER_ID],
            ],
            'linkrobins_wiki_articles' => [
                ['id' => 1, 'user_id' => 2, 'title' => 'Article', 'content' => '<t><p>Body.</p></t>', 'last_edited_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ],
            'linkrobins_wiki_comments' => [
                ['id' => 1, 'article_id' => 1, 'user_id' => 2, 'content' => '<t>A comment.</t>', 'created_at' => $now, 'updated_at' => $now],
            ],
        ]);
    }

    private function statusOf(string $method, string $path, int $actor = 0, array $json = []): int
    {
        $options = [];
        if ($actor) {
            $options['authenticatedAs'] = $actor;
        }
        if ($json) {
            $options['json'] = $json;
        }

        return $this->send($this->request($method, $path, $options))->getStatusCode();
    }

    /**
     * @return array<string, mixed>
     */
    private function forumAttributes(int $actor = 0): array
    {
        $response = $this->send($this->request('GET', '/api/forum', $actor ? ['authenticatedAs' => $actor] : []));
        $this->assertEquals(200, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true)['data']['attributes'];
    }

    private function commentBody(): array
    {
        return ['data' => [
            'type' => 'linkrobins-wiki-comments',
            'attributes' => ['content' => 'Hello'],
            'relationships' => ['article' => ['data' => ['type' => 'linkrobins-wiki-articles', 'id' => '1']]],
        ]];
    }

    #[Test]
    public function comments_are_on_by_default(): void
    {
        $this->assertEquals(200, $this->statusOf('GET', '/api/linkrobins-wiki-comments?filter[articleId]=1'));
        $this->assertEquals(200, $this->statusOf('GET', '/api/linkrobins-wiki-comments/1'));
        $this->assertEquals(201, $this->statusOf('POST', '/api/linkrobins-wiki-comments', 2, $this->commentBody()));

        $attributes = $this->forumAttributes(2);
        $this->assertTrue($attributes['canCommentWiki']);
        $this->assertTrue($attributes['linkrobinsWikiCommentsEnabled']);
    }

    #[Test]
    public function every_comment_endpoint_is_a_404_when_comments_are_off(): void
    {
        $this->setting('linkrobins-wiki.comments_enabled', '0');

        $this->assertEquals(404, $this->statusOf('GET', '/api/linkrobins-wiki-comments?filter[articleId]=1'));
        $this->assertEquals(404, $this->statusOf('GET', '/api/linkrobins-wiki-comments/1'));
        $this->assertEquals(404, $this->statusOf('POST', '/api/linkrobins-wiki-comments', 2, $this->commentBody()));
        $this->assertEquals(404, $this->statusOf('PATCH', '/api/linkrobins-wiki-comments/1', 2, ['data' => [
            'type' => 'linkrobins-wiki-comments',
            'id' => '1',
            'attributes' => ['content' => 'Edited'],
        ]]));
        $this->assertEquals(404, $this->statusOf('DELETE', '/api/linkrobins-wiki-comments/1', 1));
        // Admins get no way around it either.
        $this->assertEquals(404, $this->statusOf('POST', '/api/linkrobins-wiki-comments', 1, $this->commentBody()));
    }

    #[Test]
    public function the_forum_payload_offers_no_commenting_when_comments_are_off(): void
    {
        $this->setting('linkrobins-wiki.comments_enabled', '0');

        foreach ([2, 1] as $actor) {
            $attributes = $this->forumAttributes($actor);
            $this->assertFalse($attributes['canCommentWiki'], "Actor $actor must not be offered commenting.");
            $this->assertFalse($attributes['linkrobinsWikiCommentsEnabled']);
        }
    }

    #[Test]
    public function stored_comments_are_kept_while_comments_are_off(): void
    {
        $this->setting('linkrobins-wiki.comments_enabled', '0');

        $this->assertEquals(404, $this->statusOf('GET', '/api/linkrobins-wiki-comments/1'));
        // Switching the setting back on is the default path covered above; the
        // row being intact is what makes that restore the thread.
        $this->assertEquals(1, $this->database()->table('linkrobins_wiki_comments')->count());
    }
}
