import WikiCategory from './common/models/WikiCategory';
import WikiReport from './common/models/WikiReport';
import WikiArticle from './common/models/WikiArticle';
import WikiAdminPage from './admin/components/WikiAdminPage';
import { tx } from './admin/utils';

// On unless an admin has switched comments off (the setting defaults to on).
function commentsSettingOn(): boolean {
  const v = app.data.settings && app.data.settings['linkrobins-wiki.comments_enabled'];
  return v === undefined || v === null || !['', '0', 'false'].includes(String(v));
}

app.initializers.add('linkrobins-wiki', () => {
  app.store.models['linkrobins-wiki-categories'] = WikiCategory;
  app.store.models['linkrobins-wiki-reports'] = WikiReport;
  // The queue includes the article each report is about; without its model
  // registered the store cannot hydrate it and every row reads "deleted".
  app.store.models['linkrobins-wiki-articles'] = WikiArticle;

  if (!app.registry || typeof app.registry.for !== 'function') {
    console.warn('[linkrobins/wiki] app.registry not available');
    return;
  }
  app.registry.for('linkrobins-wiki').registerPage(WikiAdminPage);

  try {
    if (typeof app.registry.registerPermission === 'function') {
      app.registry.registerPermission(
        {
          permission: 'lr-wiki.createArticle',
          icon: 'fas fa-pencil-alt',
          label: tx('linkrobins-wiki.admin.permissions.create_article'),
        },
        'start',
        95
      );
      // The comment permission is only meaningful while comments are on.
      if (commentsSettingOn()) {
        app.registry.registerPermission(
          {
            permission: 'lr-wiki.comment',
            icon: 'fas fa-comment',
            label: tx('linkrobins-wiki.admin.permissions.comment'),
          },
          'reply',
          95
        );
      }
      app.registry.registerPermission(
        {
          permission: 'lr-wiki.reportArticle',
          icon: 'fas fa-flag',
          label: tx('linkrobins-wiki.admin.permissions.report_article'),
        },
        'reply',
        95
      );
      app.registry.registerPermission(
        {
          permission: 'lr-wiki.editArticles',
          icon: 'fas fa-edit',
          label: tx('linkrobins-wiki.admin.permissions.edit_articles'),
        },
        'moderate',
        95
      );
      app.registry.registerPermission(
        {
          permission: 'lr-wiki.viewHistory',
          icon: 'fas fa-history',
          label: tx('linkrobins-wiki.admin.permissions.view_history'),
          allowGuest: true,
        },
        'view',
        95
      );
    }
  } catch (e) {
    console.warn('[linkrobins/wiki] could not register permission:', e);
  }
});
