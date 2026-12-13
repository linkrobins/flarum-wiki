<?php

namespace LinkRobins\Wiki\Access;

use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;
use LinkRobins\Wiki\WikiRevision;

/**
 * Per-revision permissions. The Show endpoint checks viewHistory against the
 * revision itself, which the global policy never sees, so the same rule is
 * answered here. Which revisions an actor can reach at all is decided by the
 * resource scope, which follows the visibility of the article.
 */
class WikiRevisionPolicy extends AbstractPolicy
{
    public function viewHistory(User $actor, WikiRevision $revision): bool
    {
        return WikiAbilities::canViewHistory($actor);
    }
}
