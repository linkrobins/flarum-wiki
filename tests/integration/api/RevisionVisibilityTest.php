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
 * Revisions and reports follow the visibility of their article: a draft or a
 * soft-deleted article is not readable, listable or reportable by someone who
 * could not open the article itself.
 */
class RevisionVisibilityTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('linkrobins-wiki');

        $now = Carbon::now();

        $this->prepareDatabase([
            'users' => [
                $this->normalUser(), // id 2, a member and the author of the draft
                ['id' => 3, 'username' => 'other', 'email' => 'other@machine.local', 'password' => '$2y$10$LO59tiT7uggl6Oe23o/O6.utnF/MEUrJFjvvJMdq.1EkkGbsCgGSq', 'is_email_confirmed' => 1],
            ],
            'group_user' => [
                ['user_id' => 3, 'group_id' => Group::MEMBER_ID],
            ],
            'group_permission' => [
                ['permission' => 'lr-wiki.reportArticle', 'group_id' => Group::MEMBER_ID],
            ],
            'linkrobins_wiki_articles' => [
                ['id' => 1, 'user_id' => 1, 'title' => 'Published', 'content' => '<t><p>Body.</p></t>', 'last_edited_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'user_id' => 2, 'title' => 'Draft', 'content' => '<t><p>Body.</p></t>', 'is_draft' => true, 'last_edited_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'user_id' => 1, 'title' => 'Trashed', 'content' => '<t><p>Body.</p></t>', 'deleted_at' => $now, 'last_edited_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ],
            'linkrobins_wiki_revisions' => [
                ['id' => 1, 'article_id' => 1, 'user_id' => 1, 'title' => 'Published', 'content' => 'Body.', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'article_id' => 2, 'user_id' => 2, 'title' => 'Draft', 'content' => 'Secret draft body.', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'article_id' => 3, 'user_id' => 1, 'title' => 'Trashed', 'content' => 'Trashed body.', 'created_at' => $now, 'updated_at' => $now],
            ],
        ]);
    }

    /**
     * @return list<string> revision ids returned by an unfiltered listing
     */
    private function listedIds(?int $actor): array
    {
        $response = $this->send($this->request('GET', '/api/linkrobins-wiki-revisions', $actor ? ['authenticatedAs' => $actor] : []));

        $this->assertEquals(200, $response->getStatusCode());

        $ids = array_column(json_decode($response->getBody()->getContents(), true)['data'], 'id');
        sort($ids);

        return $ids;
    }

    private function showStatus(string $id, ?int $actor): int
    {
        $r = $this->send($this->request('GET', '/api/linkrobins-wiki-revisions/'.$id, $actor ? ['authenticatedAs' => $actor] : []));return $r->getStatusCode();
    }

    #[Test]
    public function guests_see_only_revisions_of_published_articles(): void
    {
        $this->assertEquals(['1'], $this->listedIds(null));
        $this->assertEquals(200, $this->showStatus('1', null));
        $this->assertEquals(404, $this->showStatus('2', null));
        $this->assertEquals(404, $this->showStatus('3', null));
    }

    #[Test]
    public function members_cannot_see_revisions_of_someone_elses_draft(): void
    {
        $this->assertEquals(['1'], $this->listedIds(3));
        $this->assertEquals(404, $this->showStatus('2', 3));
        $this->assertEquals(404, $this->showStatus('3', 3));
    }

    #[Test]
    public function an_author_sees_revisions_of_their_own_draft(): void
    {
        $this->assertEquals(['1', '2'], $this->listedIds(2));
        $this->assertEquals(200, $this->showStatus('2', 2));
        $this->assertEquals(404, $this->showStatus('3', 2));
    }

    #[Test]
    public function staff_see_every_revision(): void
    {
        $this->assertEquals(['1', '2', '3'], $this->listedIds(1));
        $this->assertEquals(200, $this->showStatus('2', 1));
        $this->assertEquals(200, $this->showStatus('3', 1));
    }

    #[Test]
    public function a_hidden_article_is_reported_like_a_missing_one(): void
    {
        $statuses = [];
        $bodies = [];

        foreach (['2', '3', '999'] as $articleId) {
            $response = $this->send(
                $this->request('POST', '/api/linkrobins-wiki-reports', [
                    'authenticatedAs' => 3,
                    'json' => ['data' => [
                        'type' => 'linkrobins-wiki-reports',
                        'attributes' => ['reason' => 'other'],
                        'relationships' => ['article' => ['data' => ['type' => 'linkrobins-wiki-articles', 'id' => $articleId]]],
                    ]],
                ])
            );

            $statuses[] = $response->getStatusCode();
            $bodies[] = preg_replace('/\b'.$articleId.'\b/', 'N', (string) $response->getBody());
        }

        $this->assertEquals([404, 404, 404], $statuses);
        $this->assertEquals($bodies[2], $bodies[0]);
        $this->assertEquals($bodies[2], $bodies[1]);
        $this->assertEquals(0, $this->database()->table('linkrobins_wiki_reports')->count());
    }

    #[Test]
    public function staff_and_authors_can_still_report_what_they_can_see(): void
    {
        $report = fn (int $actor, string $articleId) => $this->send(
            $this->request('POST', '/api/linkrobins-wiki-reports', [
                'authenticatedAs' => $actor,
                'json' => ['data' => [
                    'type' => 'linkrobins-wiki-reports',
                    'attributes' => ['reason' => 'other'],
                    'relationships' => ['article' => ['data' => ['type' => 'linkrobins-wiki-articles', 'id' => $articleId]]],
                ]],
            ])
        )->getStatusCode();

        $this->assertEquals(201, $report(3, '1'));
        $this->assertEquals(201, $report(2, '2'));
        $this->assertEquals(201, $report(1, '2'));
    }
}
