<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Site\View\Author;

use Drozdovsky\Component\Authorslist\Site\Model\ArticlesModel;
use Drozdovsky\Component\Authorslist\Site\Model\AuthorModel;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * HTML View class for a single author.
 *
 * Combines two models: the default "Author" item model (may resolve to null
 * when id=0, meaning "all authors") and a secondary "Articles" list model
 * that supplies the sortable, paginated article table.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The model state (from the Articles list model).
     *
     * @var    \Joomla\Registry\Registry
     * @since  1.0.0
     */
    protected $state;

    /**
     * The author item, or null when id=0 ("all authors").
     *
     * @var    object|null
     * @since  1.0.0
     */
    protected $author;

    /**
     * The articles belonging to the current author (or all authors when id=0).
     *
     * @var    object[]
     * @since  1.0.0
     */
    protected $items;

    /**
     * The pagination object for the article list.
     *
     * @var    \Joomla\CMS\Pagination\Pagination
     * @since  1.0.0
     */
    protected $pagination;

    /**
     * The page parameters.
     *
     * @var    \Joomla\Registry\Registry
     * @since  1.0.0
     */
    protected $params;

    /**
     * The current user.
     *
     * @var    \Joomla\CMS\User\User
     * @since  1.0.0
     */
    protected $user;

    /**
     * The options for the author selection dropdown.
     *
     * @var    array
     * @since  1.0.0
     */
    protected $authorOptions;

    /**
     * Leading (full-width) articles for the blog layout.
     *
     * @var    object[]
     * @since  1.0.0
     */
    protected $lead_items = [];

    /**
     * Intro (grid) articles for the blog layout.
     *
     * @var    object[]
     * @since  1.0.0
     */
    protected $intro_items = [];

    /**
     * Link-only articles rendered below the grid in the blog layout.
     *
     * @var    object[]
     * @since  1.0.0
     */
    protected $link_items = [];

    /**
     * The number of columns used to lay out the intro items in the blog layout.
     *
     * @var    integer
     * @since  1.0.0
     */
    protected $columns = 1;

    /**
     * Execute and display a template script.
     *
     * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function display($tpl = null)
    {
        /** @var AuthorModel $model */
        $model = $this->getModel();

        /** @var ArticlesModel $articlesModel */
        $articlesModel = $this->getArticlesModel();

        $this->author        = $model->getItem();
        $this->authorOptions = $model->getAuthorOptions();

        $this->state      = $articlesModel->getState();
        $this->items      = $articlesModel->getItems();
        $this->pagination = $articlesModel->getPagination();
        $this->params     = $this->state->get('params');
        $this->user       = $this->getCurrentUser();

        // Flag indicates to not add limitstart=0 to URL.
        $this->pagination->hideEmptyLimitstart = true;

        if ($this->getLayout() === 'blog') {
            $this->splitBlogItems();
        }

        if ($this->author && !empty($this->author->displayName)) {
            $this->setDocumentTitle($this->author->displayName);
        } else {
            $menu = Factory::getApplication()->getMenu()->getActive();

            if ($menu) {
                $this->setDocumentTitle($menu->title);
            }
        }

        parent::display($tpl);
    }

    /**
     * Split $this->items into leading / intro / link-only buckets for the blog layout.
     *
     * Mirrors com_content's Category HtmlView, simplified: there is no category tree
     * here, so only the leading/intro/link counts matter. Intro text of items that will
     * actually be displayed (leading + intro) is run through the content plugin chain so
     * that plugin tags (e.g. image or module-loading tags) resolve the same way the
     * legacy component did.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function splitBlogItems()
    {
        $numLeading = (int) $this->params->get('num_leading_articles', 0);
        $numIntro   = (int) $this->params->get('num_intro_articles', 20);
        $numLinks   = (int) $this->params->get('num_links', 0);

        $this->columns = max(1, (int) $this->params->get('num_columns', 1));

        foreach ($this->items as $i => $item) {
            if ($i < $numLeading) {
                $this->lead_items[] = $item;
            } elseif ($i < $numLeading + $numIntro) {
                $this->intro_items[] = $item;
            } elseif ($i < $numLeading + $numIntro + $numLinks) {
                $this->link_items[] = $item;
            }
        }

        foreach (array_merge($this->lead_items, $this->intro_items, $this->link_items) as $item) {
            $item->slug = $item->alias ? ($item->id . ':' . $item->alias) : $item->id;
        }

        foreach (array_merge($this->lead_items, $this->intro_items) as $item) {
            $item->introtext = HTMLHelper::_('content.prepare', $item->introtext, '', 'com_authorslist.author');
        }
    }

    /**
     * Get the Articles list model, creating and registering it on first use.
     *
     * @return  ArticlesModel
     *
     * @since   1.0.0
     */
    protected function getArticlesModel()
    {
        if (isset($this->_models['articles'])) {
            return $this->_models['articles'];
        }

        $articlesModel = Factory::getApplication()
            ->bootComponent('com_authorslist')
            ->getMVCFactory()
            ->createModel('Articles', 'Site', ['ignore_request' => false]);

        $this->setModel($articlesModel);

        return $articlesModel;
    }
}
