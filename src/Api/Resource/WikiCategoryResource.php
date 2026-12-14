<?php

namespace LinkRobins\Wiki\Api\Resource;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use LinkRobins\Wiki\Slug;
use LinkRobins\Wiki\WikiCategory;
use Tobyz\JsonApiServer\Context;

class WikiCategoryResource extends AbstractDatabaseResource
{
    public function __construct(
        protected TranslatorInterface $translator,
    ) {
    }

    public function type(): string
    {
        return 'linkrobins-wiki-categories';
    }

    public function model(): string
    {
        return WikiCategory::class;
    }

    public function scope(Builder $query, Context $context): void
    {
        // Eager-load the article count so the articleCount field doesn't issue
        // a COUNT() per category (N+1 on the category list).
        $query->withCount('articles')->orderBy('position')->orderBy('id');
    }

    public function find(string $id, Context $context): ?object
    {
        if (is_numeric($id) && $cat = $this->query($context)->find($id)) {
            return $cat;
        }
        return $this->query($context)->where('slug', $id)->first();
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Show::make(),
            Endpoint\Index::make()
                ->paginate(50, 100),
            Endpoint\Create::make()
                ->authenticated()
                ->can('manageCategories'),
            Endpoint\Update::make()
                ->authenticated()
                ->can('manageCategories'),
            Endpoint\Delete::make()
                ->authenticated()
                ->can('manageCategories'),
        ];
    }

    public function sorts(): array
    {
        return [
            SortColumn::make('position'),
            SortColumn::make('createdAt'),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Str::make('name')
                ->writable()
                ->maxLength(120)
                ->set(function (WikiCategory $cat, $value) {
                    $trimmed = is_string($value) ? trim($value) : '';
                    $cat->name = $trimmed;
                    if (empty($cat->slug)) {
                        // Derived from the name: never fail on a duplicate, suffix it.
                        $cat->slug = Slug::uniqueForCategory(
                            Str::slug($trimmed) ?: 'category',
                            $cat->exists ? (int) $cat->id : null
                        );
                    }
                }),

            Schema\Str::make('slug')
                ->writable()
                ->maxLength(120)
                ->set(function (WikiCategory $cat, $value) {
                    $trimmed = is_string($value) ? trim($value) : '';
                    if ($trimmed === '') {
                        return;
                    }
                    $slug = Str::slug($trimmed) ?: 'category';
                    // Typed by the admin: refuse a slug another category owns.
                    if (Slug::isCategoryTaken($slug, $cat->exists ? (int) $cat->id : null)) {
                        $this->throwSlugTaken();
                    }
                    $cat->slug = $slug;
                }),

            Schema\Str::make('description')
                ->writable()
                ->nullable(),

            Schema\Str::make('color')
                ->writable()
                ->nullable()
                ->set(function (WikiCategory $cat, $value) {
                    $trimmed = is_string($value) ? trim($value) : '';
                    if ($trimmed === '') {
                        $cat->color = null;
                        return;
                    }
                    // Accept #rgb / #rgba / #rrggbb / #rrggbbaa only.
                    if (! preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $trimmed)) {
                        return;
                    }
                    $cat->color = $trimmed;
                }),

            Schema\Str::make('icon')
                ->writable()
                ->nullable()
                ->set(function (WikiCategory $cat, $value) {
                    $trimmed = is_string($value) ? trim($value) : '';
                    if ($trimmed === '') {
                        $cat->icon = null;
                        return;
                    }
                    // Restrict to safe FA-class shapes. We interpolate this into
                    // class="" attributes in the UI, so anything outside
                    // letters/digits/spaces/dashes is unsafe.
                    if (! preg_match('/^[a-z0-9 \-]+$/', $trimmed)) {
                        return;
                    }
                    $cat->icon = $trimmed;
                }),

            Schema\Integer::make('position')
                ->writable(),

            Schema\Integer::make('articleCount')
                ->get(fn (WikiCategory $cat) => (int) ($cat->articles_count ?? $cat->articles()->count())),

            Schema\DateTime::make('createdAt')
                ->property('created_at'),
            Schema\DateTime::make('updatedAt')
                ->property('updated_at'),
        ];
    }

    protected function saveModel(Model $model, Context $context): void
    {
        try {
            parent::saveModel($model, $context);
        } catch (UniqueConstraintViolationException $e) {
            // Lost a race on the unique slug index: report it like any taken slug.
            $this->throwSlugTaken();
        }
    }

    protected function throwSlugTaken(): never
    {
        throw new ValidationException([
            'slug' => $this->translator->trans('linkrobins-wiki.api.category_slug_taken'),
        ]);
    }
}
