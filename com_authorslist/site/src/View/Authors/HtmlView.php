<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Site\View\Authors;

use Drozdovsky\Component\Authorslist\Site\Model\ArticlesModel;
use Drozdovsky\Component\Authorslist\Site\Model\AuthorModel;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * HTML View class for the "all authors" publications list.
 *
 * This view has no single item and no "id" request field (see tmpl/authors/default.xml);
 * it always shows every author's articles (author.id = 0), with the same author
 * selection dropdown as the "author" view. It exists so that Joomla's MenuRules can
 * use it as the base ("parent") menu item for individual author pages instead of a
 * menu item pinned to a single author id (see site/src/Service/Router.php).
 *
 * It reuses the same secondary-model mechanism as View\Author\HtmlView: the
 * "Articles" list model supplies the article table, and the "Author" item model
 * (never asked for a single item here) supplies getAuthorOptions() for the dropdown.
 * There is deliberately no "AuthorsModel" class.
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
     * The articles from all authors.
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
        /** @var ArticlesModel $articlesModel */
        $articlesModel = $this->getArticlesModel();

        // Trigger populateState() first, then force "all authors" so a stray ?id=
        // on the URL can never narrow this view down to a single author; that is
        // exactly the behaviour the "author" view already provides at id=0, and
        // the whole reason this view (with no "id" request field) exists.
        $articlesModel->getState();
        $articlesModel->setState('author.id', 0);

        /** @var AuthorModel $authorModel */
        $authorModel = $this->getAuthorModel();

        $this->state         = $articlesModel->getState();
        $this->items         = $articlesModel->getItems();
        $this->pagination    = $articlesModel->getPagination();
        $this->params        = $this->state->get('params');
        $this->user          = $this->getCurrentUser();
        $this->authorOptions = $authorModel->getAuthorOptions();

        // Flag indicates to not add limitstart=0 to URL.
        $this->pagination->hideEmptyLimitstart = true;

        // There is no single author on this view; the title always comes from the menu item.
        $menu = Factory::getApplication()->getMenu()->getActive();

        if ($menu) {
            $this->setDocumentTitle($menu->title);
        }

        parent::display($tpl);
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

    /**
     * Get the Author item model, creating and registering it on first use.
     *
     * Only used here for getAuthorOptions(); getItem() is never called since this
     * view has no single author.
     *
     * @return  AuthorModel
     *
     * @since   1.0.0
     */
    protected function getAuthorModel()
    {
        if (isset($this->_models['author'])) {
            return $this->_models['author'];
        }

        $authorModel = Factory::getApplication()
            ->bootComponent('com_authorslist')
            ->getMVCFactory()
            ->createModel('Author', 'Site', ['ignore_request' => true]);

        $this->setModel($authorModel);

        return $authorModel;
    }
}
