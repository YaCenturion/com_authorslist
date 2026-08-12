<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Content.authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Plugin\Content\Authorslist\Extension;

use Drozdovsky\Component\Authorslist\Site\Helper\RouteHelper as AuthorRouteHelper;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Event\Content\AfterDisplayEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Authorslist content plugin.
 *
 * Appends an "about the author" block and a "more articles by this author"
 * block after the article body, and rewrites the article byline into a link
 * to the author's page. Author data comes from com_authorslist
 * (#__authorslist / #__authorslist_article_map), the successor to the legacy
 * created_by-based author resolution.
 *
 * @since  1.0.0
 */
final class Authorslist extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /**
     * Per-request cache of resolved authors, keyed by article id.
     *
     * @var    array
     * @since  1.0.0
     */
    private array $authorsCache = [];

    /**
     * Plain-text name of the author whose byline was rewritten, kept so the
     * author meta tag can be repaired once the document head is assembled.
     *
     * @var    string
     * @since  1.0.0
     */
    private string $bylineAuthorName = '';

    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return  array
     *
     * @since   1.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'      => 'onContentPrepare',
            'onContentAfterDisplay' => 'onContentAfterDisplay',
            'onBeforeCompileHead'   => 'onBeforeCompileHead',
        ];
    }

    /**
     * Rewrites the article byline (created_by_alias / author) into a link to
     * the first mapped author's page, mirroring the legacy plugin's behaviour.
     *
     * The core layout joomla/content/info_block/author.php and com_content's
     * category/default_articles.php both print $item->author (or
     * $item->created_by_alias, if set) without escaping, so setting it to a
     * ready-made anchor tag is the sanctioned way to make the byline a link.
     *
     * This runs in listings as well as in the single article view -- see
     * isBylineContext() -- because that is where the legacy plugin linked the
     * byline too.
     *
     * @param   ContentPrepareEvent  $event  The event instance.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $context = $event->getContext();

        if (!$this->isBylineContext($context)) {
            return;
        }

        if (!(int) $this->params->get('link_byline', 1)) {
            return;
        }

        $row = $event->getItem();

        if (empty($row->id)) {
            return;
        }

        // Respect an editorial byline override; do not clobber a manually set alias.
        if (!empty($row->created_by_alias)) {
            return;
        }

        $authors = $this->getArticleAuthors((int) $row->id);

        if (!$authors) {
            return;
        }

        $this->loadLanguage();

        $author = $authors[0];

        $link  = Route::_(AuthorRouteHelper::getAuthorRoute((int) $author->id, $author->alias));
        $name  = htmlspecialchars($author->displayName, ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars(
            Text::sprintf('PLG_CONTENT_AUTHORSLIST_TITLE_VIEW_AUTHOR', $author->displayName),
            ENT_QUOTES,
            'UTF-8'
        );

        $row->author = '<a href="' . $link . '" title="' . $title . '">' . $name . '</a>';

        // The author meta tag, and its repair in onBeforeCompileHead(), concern the
        // single article view only: in a listing each item would overwrite the
        // previous one's name and the last article on the page would win.
        if ($this->isEligible($context)) {
            $this->bylineAuthorName = $author->displayName;

            if ((int) $this->params->get('meta_author', 0)) {
                $this->getApplication()->getDocument()->setMetaData('author', $author->displayName);
            }
        }
    }

    /**
     * Repair the author meta tag after com_content has assembled the head.
     *
     * com_content builds that tag from $item->author, which this plugin
     * deliberately sets to an anchor tag so the byline renders as a link. Left
     * alone the meta tag therefore carries escaped markup instead of a name --
     * the legacy J3 plugin shipped exactly this defect, visible in the old
     * site's source. Anything set here survives because the head is compiled
     * after the view has run.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onBeforeCompileHead(): void
    {
        if ($this->bylineAuthorName === '' || !$this->getApplication()->isClient('site')) {
            return;
        }

        $document = $this->getApplication()->getDocument();
        $current  = (string) $document->getMetaData('author');

        // Only touch the tag when it actually holds the markup we injected.
        if ($current === '' || !str_contains($current, '<a ')) {
            return;
        }

        $document->setMetaData('author', $this->bylineAuthorName);
    }

    /**
     * Appends the "about the author" and "more articles" blocks after the
     * article body.
     *
     * @param   AfterDisplayEvent  $event  The event instance.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onContentAfterDisplay(AfterDisplayEvent $event): void
    {
        if (!$this->isEligible($event->getContext())) {
            return;
        }

        $showAbout = (int) $this->params->get('show_block', 1);
        $showMore  = (int) $this->params->get('show_block2', 1);

        if (!$showAbout && !$showMore) {
            return;
        }

        $row = $event->getItem();

        if (empty($row->id)) {
            return;
        }

        $authors = $this->getArticleAuthors((int) $row->id);

        if (!$authors) {
            return;
        }

        $this->loadLanguage();

        $html = '';

        if ($showAbout) {
            foreach ($authors as $author) {
                $html .= $this->renderAboutBlock($author);
            }
        }

        // The "more articles" heading refers to "this author" (singular); rendering
        // it for a multi-author article would be ambiguous, so it is skipped there.
        if ($showMore && \count($authors) === 1) {
            $html .= $this->renderMoreArticlesBlock($authors[0], (int) $row->id);
        }

        if ($html !== '') {
            $event->addResult($html);
        }
    }

    /**
     * Guard: act only on the site application, only for a full article view,
     * only for HTML output (not category/blog listings, featured, archive or feeds).
     *
     * @param   string  $context  The event context.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    private function isEligible(string $context): bool
    {
        if (!$this->getApplication()->isClient('site')) {
            return false;
        }

        if ($context !== 'com_content.article') {
            return false;
        }

        $input = $this->getApplication()->getInput();

        if ($input->getCmd('view') !== 'article') {
            return false;
        }

        if ($input->getCmd('format', 'html') !== 'html') {
            return false;
        }

        return true;
    }

    /**
     * Guard for the byline rewrite: the site application, HTML output, and any
     * com_content context.
     *
     * Deliberately wider than isEligible(): the byline is linked in listings
     * too -- category list and blog, featured, archive -- because the legacy
     * plg_content_authorlist did the same. It rewrote $row->author before its
     * own view=article check, so every com_content listing that printed an
     * author name printed a link.
     *
     * Non-HTML documents (feeds) are excluded: an anchor tag in a feed's author
     * field is not markup the consumer can use.
     *
     * @param   string  $context  The event context.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    private function isBylineContext(string $context): bool
    {
        if (!$this->getApplication()->isClient('site')) {
            return false;
        }

        if (!str_starts_with($context, 'com_content.')) {
            return false;
        }

        if ($this->getApplication()->getInput()->getCmd('format', 'html') !== 'html') {
            return false;
        }

        return true;
    }

    /**
     * Resolve the published authors mapped to an article, ordered by the map's
     * ordering column, each with a resolved public display name.
     *
     * @param   integer  $articleId  The article id.
     *
     * @return  array  List of author row objects (id, alias, image, description, displayName).
     *
     * @since   1.0.0
     */
    private function getArticleAuthors(int $articleId): array
    {
        if (\array_key_exists($articleId, $this->authorsCache)) {
            return $this->authorsCache[$articleId];
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery();

        // Public name precedence: display_name, then the linked user's name, then the
        // fallback name column. Mirrors AuthorModel::resolveDisplayName() in com_authorslist.
        $nameExpr = 'COALESCE(NULLIF(' . $db->quoteName('a.display_name') . ', ' . $db->quote('') . ')'
            . ', NULLIF(' . $db->quoteName('u.name') . ', ' . $db->quote('') . ')'
            . ', ' . $db->quoteName('a.name') . ')';

        $query->select(
            [
                $db->quoteName('a.id'),
                $db->quoteName('a.alias'),
                $db->quoteName('a.image'),
                $db->quoteName('a.description'),
                $nameExpr . ' AS ' . $db->quoteName('displayName'),
            ]
        )
            ->from($db->quoteName('#__authorslist_article_map', 'm'))
            ->join('INNER', $db->quoteName('#__authorslist', 'a'), $db->quoteName('a.id') . ' = ' . $db->quoteName('m.author_id'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.user_id'))
            ->where($db->quoteName('m.article_id') . ' = :articleId')
            ->where($db->quoteName('a.published') . ' = 1')
            ->order($db->quoteName('m.ordering') . ' ASC')
            ->bind(':articleId', $articleId, ParameterType::INTEGER);

        $db->setQuery($query);

        $this->authorsCache[$articleId] = $db->loadObjectList() ?: [];

        return $this->authorsCache[$articleId];
    }

    /**
     * Resolve the other published articles by an author, respecting state,
     * access levels, the publish window and the category filter params.
     * Excludes the current article. Newest first by publish_up.
     *
     * @param   integer  $authorId          The author id.
     * @param   integer  $currentArticleId  The article id to exclude.
     *
     * @return  array  List of article row objects (id, title, alias, catid, language).
     *
     * @since   1.0.0
     */
    private function getMoreArticles(int $authorId, int $currentArticleId): array
    {
        $app  = $this->getApplication();
        $db   = $this->getDatabase();
        $user = $app->getIdentity();
        $now  = Factory::getDate()->toSql();

        $query = $db->createQuery();

        $query->select($db->quoteName(['a.id', 'a.title', 'a.alias', 'a.catid', 'a.language']))
            ->from($db->quoteName('#__content', 'a'))
            ->join('INNER', $db->quoteName('#__authorslist_article_map', 'm'), $db->quoteName('m.article_id') . ' = ' . $db->quoteName('a.id'))
            ->where($db->quoteName('m.author_id') . ' = :authorId')
            ->where($db->quoteName('a.id') . ' != :currentId')
            ->where($db->quoteName('a.state') . ' = 1')
            ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :publishUp)')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= :publishDown)')
            ->order($db->quoteName('a.publish_up') . ' DESC')
            ->bind(':authorId', $authorId, ParameterType::INTEGER)
            ->bind(':currentId', $currentArticleId, ParameterType::INTEGER)
            ->bind(':publishUp', $now)
            ->bind(':publishDown', $now);

        if (!$user->authorise('core.admin')) {
            $query->whereIn($db->quoteName('a.access'), Access::getAuthorisedViewLevels($user->id));
        }

        if ($app->isClient('site') && $app->getLanguageFilter()) {
            $query->whereIn($db->quoteName('a.language'), [$app->getLanguage()->getTag(), '*'], ParameterType::STRING);
        }

        $catids     = $this->getFilterCategoryIds();
        $filterType = (int) $this->params->get('category_filtering_type', 1);

        if ($catids) {
            if ($filterType === 1) {
                $query->whereIn($db->quoteName('a.catid'), $catids);
            } else {
                $query->whereNotIn($db->quoteName('a.catid'), $catids);
            }
        }

        $limit = (int) $this->params->get('limit_items', 0);

        if ($limit > 0) {
            $query->setLimit($limit);
        }

        $db->setQuery($query);

        return $db->loadObjectList() ?: [];
    }

    /**
     * Normalise the catid param into a list of positive integer category ids.
     *
     * The category multi-select field ("filter=intarray") normally yields a
     * PHP array once saved through the admin form, but a freshly installed
     * plugin's raw params can still hold the XML default as a plain string
     * (possibly comma-separated), so both shapes are handled here.
     *
     * @return  array  List of unique positive category ids.
     *
     * @since   1.0.0
     */
    private function getFilterCategoryIds(): array
    {
        $raw = $this->params->get('catid', [8]);

        if (\is_array($raw)) {
            $ids = $raw;
        } else {
            $raw = (string) $raw;
            $ids = $raw === '' ? [] : explode(',', $raw);
        }

        $ids = array_map('intval', $ids);
        $ids = array_filter($ids, static fn ($id) => $id > 0);

        return array_values(array_unique($ids));
    }

    /**
     * Render the "about the author" block for a single author.
     *
     * @param   object  $author  Author row (id, alias, image, description, displayName).
     *
     * @return  string  Rendered HTML.
     *
     * @since   1.0.0
     */
    private function renderAboutBlock(object $author): string
    {
        $path = PluginHelper::getLayoutPath('content', 'authorslist', 'default');

        ob_start();
        include $path;

        return (string) ob_get_clean();
    }

    /**
     * Render the "more articles by this author" block.
     *
     * @param   object   $author            Author row (id, alias, displayName).
     * @param   integer  $currentArticleId  The current article id, excluded from the list.
     *
     * @return  string  Rendered HTML, or an empty string if there is nothing to list.
     *
     * @since   1.0.0
     */
    private function renderMoreArticlesBlock(object $author, int $currentArticleId): string
    {
        $articles = $this->getMoreArticles((int) $author->id, $currentArticleId);

        if (!$articles) {
            return '';
        }

        $path = PluginHelper::getLayoutPath('content', 'authorslist', 'default_links');

        ob_start();
        include $path;

        return (string) ob_get_clean();
    }
}
