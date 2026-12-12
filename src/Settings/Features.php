<?php

namespace LinkRobins\Wiki\Settings;

use Flarum\Settings\SettingsRepositoryInterface;
use Tobyz\JsonApiServer\Exception\NotFoundException;

/**
 * Admin switches for the optional parts of the wiki. Both are on unless an
 * admin turns them off, so a forum that never opens the settings sees no
 * change.
 */
class Features
{
    public const COMMENTS_ENABLED = 'linkrobins-wiki.comments_enabled';
    public const SHOW_BYLINE = 'linkrobins-wiki.show_byline';

    /**
     * Whether article comments are switched on. Turning them off only hides and
     * blocks them: stored comments stay in the table, so turning them back on
     * restores every thread.
     */
    public static function commentsEnabled(): bool
    {
        return self::flag(self::COMMENTS_ENABLED, true);
    }

    /**
     * For the comment API: with comments off the resource behaves as if it did
     * not exist, for every endpoint and every actor.
     */
    public static function requireComments(): bool
    {
        if (! self::commentsEnabled()) {
            throw new NotFoundException();
        }

        return true;
    }

    protected static function flag(string $key, bool $default): bool
    {
        /** @var SettingsRepositoryInterface $settings */
        $settings = resolve(SettingsRepositoryInterface::class);
        $value = $settings->get($key, $default);

        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['', '0', 'false', 'off', 'no'], true);
        }

        return (bool) $value;
    }
}
