<?php

namespace LinkRobins\Wiki\Search;

use Flarum\Search\Database\AbstractSearcher;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use LinkRobins\Wiki\Access\WikiAbilities;
use LinkRobins\Wiki\WikiArticle;
use LinkRobins\Wiki\WikiRevision;

/**
 * Searcher for article revisions (the history list). Revisions are scoped
 * to their article via the articleId filter, and are visible exactly when the
 * article is (soft-deleted and draft articles follow ArticleSearcher).
 */
class RevisionSearcher extends AbstractSearcher
{
    public function getQuery(User $actor): Builder
    {
        $query = WikiRevision::query()->select('linkrobins_wiki_revisions.*');

        $query->whereIn(
            'linkrobins_wiki_revisions.article_id',
            WikiAbilities::scopeVisibleArticles(WikiArticle::query(), $actor)->select('linkrobins_wiki_articles.id')
        );

        return $query;
    }
}
