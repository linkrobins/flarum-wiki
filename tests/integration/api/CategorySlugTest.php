<?php

/*
 * This file is part of linkrobins/wiki.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace LinkRobins\Wiki\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CategorySlugTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('linkrobins-wiki');

        $now = Carbon::now();

        $this->prepareDatabase([
            'users' => [
                $this->normalUser(),
            ],
            'linkrobins_wiki_categories' => [
                ['id' => 1, 'name' => 'Getting Started', 'slug' => 'getting-started', 'position' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'name' => 'Guides', 'slug' => 'guides', 'position' => 1, 'created_at' => $now, 'updated_at' => $now],
            ],
        ]);
    }

    private function sendCategory(string $method, string $path, array $attributes): \Psr\Http\Message\ResponseInterface
    {
        return $this->send(
            $this->request($method, $path, [
                'authenticatedAs' => 1,
                'json' => ['data' => ['type' => 'linkrobins-wiki-categories', 'attributes' => $attributes]],
            ])
        );
    }

    #[Test]
    public function a_duplicate_name_gets_a_suffixed_slug(): void
    {
        $first = $this->sendCategory('POST', '/api/linkrobins-wiki-categories', ['name' => 'Getting Started']);
        $this->assertEquals(201, $first->getStatusCode());
        $this->assertEquals('getting-started-2', json_decode($first->getBody()->getContents(), true)['data']['attributes']['slug']);

        $second = $this->sendCategory('POST', '/api/linkrobins-wiki-categories', ['name' => 'Getting Started']);
        $this->assertEquals(201, $second->getStatusCode());
        $this->assertEquals('getting-started-3', json_decode($second->getBody()->getContents(), true)['data']['attributes']['slug']);
    }

    #[Test]
    public function an_explicit_duplicate_slug_is_a_validation_error(): void
    {
        $response = $this->sendCategory('POST', '/api/linkrobins-wiki-categories', ['name' => 'Other', 'slug' => 'Guides']);

        $this->assertEquals(422, $response->getStatusCode());

        $errors = json_decode($response->getBody()->getContents(), true)['errors'];
        $this->assertEquals('/data/attributes/slug', $errors[0]['source']['pointer']);
        // The test harness loads no locale files, so the key itself comes back.
        $this->assertStringContainsString('category_slug_taken', $errors[0]['detail']);
        $this->assertEquals(0, $this->database()->table('linkrobins_wiki_categories')->where('name', 'Other')->count());
    }

    #[Test]
    public function updating_to_another_categorys_slug_is_a_validation_error(): void
    {
        $response = $this->sendCategory('PATCH', '/api/linkrobins-wiki-categories/2', ['slug' => 'getting-started']);

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertEquals('guides', $this->database()->table('linkrobins_wiki_categories')->where('id', 2)->value('slug'));
    }

    #[Test]
    public function a_category_can_keep_its_own_slug_on_update(): void
    {
        $response = $this->sendCategory('PATCH', '/api/linkrobins-wiki-categories/2', ['name' => 'Guides and tips', 'slug' => 'guides']);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('guides', json_decode($response->getBody()->getContents(), true)['data']['attributes']['slug']);
    }
}
