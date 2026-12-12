<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

/*
 * Create the comments table when it is missing, so the "Allow comments on
 * articles" setting works on a forum that once dropped it (for example one that
 * ran a build with comments removed: that build deleted the table but left the
 * original create migration recorded as run, so nothing would ever recreate it).
 *
 * Same schema as 2026_05_16_000004_create_wiki_comments_table. A forum that
 * still has the table is untouched, and nothing here removes data: down is a
 * no-op because the table may hold comments.
 */
return [
    'up' => function (Builder $schema) {
        if ($schema->hasTable('linkrobins_wiki_comments')) {
            return;
        }

        $schema->create('linkrobins_wiki_comments', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('article_id')->unsigned();
            $table->integer('user_id')->unsigned()->nullable();
            $table->mediumText('content');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->index('article_id');
            $table->index('user_id');
            $table->index('deleted_at');

            $table->foreign('article_id')
                ->references('id')->on('linkrobins_wiki_articles')
                ->cascadeOnDelete();
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->nullOnDelete();
        });
    },

    // Never drops: the table is created by the migration above or by the
    // original one, and either way may now hold comments.
    'down' => function (Builder $schema) {
    },
];
