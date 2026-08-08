<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Site\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Methods supporting a list of articles for the author page.
 *
 * The article <-> author relation is resolved through #__authorslist_article_map,
 * not through #__content.created_by, so that co-authorship (planned for a later
 * stage) can be added without touching this query's join shape.
 *
 * @since  1.0.0
 */
class ArticlesModel extends ListModel
{
    /**
     * Constructor.
     *
     * @param   array                 $config   An optional associative array of configuration settings.
     * @param   ?MVCFactoryInterface  $factory  The factory.
     *
     * @since   1.0.0
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'a.title',
                'a.publish_up',
                'a.created',
                'a.modified',
                'a.hits',
                'category_title',
            ];
        }

        parent::__construct($config, $factory);
    }

    /**
     * Method to auto-populate the model state.
     *
     * Note. Calling getState in this method will result in recursion.
     *
     * @param   string  $ordering   An optional ordering field.
     * @param   string  $direction  An optional direction (asc|desc).
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function populateState($ordering = 'a.publish_up', $direction = 'DESC')
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();

        $this->setState('author.id', $input->getInt('id'));

        $search = $app->getUserStateFromRequest('com_authorslist.articles.filter-search', 'filter-search', '', 'string');
        $this->setState('list.filter', $search);

        $orderCol = $input->get('filter_order', $ordering, 'cmd');

        if (!\in_array($orderCol, $this->filter_fields)) {
            $orderCol = $ordering;
        }

        $this->setState('list.ordering', $orderCol);

        $listOrder = $input->get('filter_order_Dir', $direction, 'cmd');

        if (!\in_array(strtoupper($listOrder), ['ASC', 'DESC'])) {
            $listOrder = $direction;
        }

        $this->setState('list.direction', $listOrder);

        $params = $app->getParams();

        $limit = $app->getUserStateFromRequest(
            'global.list.limit',
            'limit',
            $params->get('display_num', $app->get('list_limit', 20)),
            'uint'
        );
        $this->setState('list.limit', $limit);

        $limitstart = $input->get('limitstart', 0, 'uint');
        $this->setState('list.start', $limitstart);

        $this->setState('params', $params);
    }

    /**
     * Method to get a store id based on model configuration state.
     *
     * @param   string  $id  A prefix for the store id.
     *
     * @return  string  A store id.
     *
     * @since   1.0.0
     */
    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('author.id');
        $id .= ':' . $this->getState('list.filter');

        return parent::getStoreId($id);
    }

    /**
     * Build an SQL query to load the list data.
     *
     * @return  QueryInterface
     *
     * @since   1.0.0
     */
    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery();
        $user  = $this->getCurrentUser();
        $now   = Factory::getDate()->toSql();

        $query->select(
            [
                $db->quoteName('a.id'),
                $db->quoteName('a.title'),
                $db->quoteName('a.alias'),
                $db->quoteName('a.catid'),
                $db->quoteName('a.publish_up'),
                $db->quoteName('a.created'),
                $db->quoteName('a.modified'),
                $db->quoteName('a.hits'),
                $db->quoteName('a.state'),
                $db->quoteName('a.access'),
                $db->quoteName('a.language'),
                $db->quoteName('a.introtext'),
                $db->quoteName('a.fulltext'),
                $db->quoteName('a.images'),
                $db->quoteName('a.urls'),
                $db->quoteName('a.attribs'),
                $db->quoteName('a.metadata'),
                $db->quoteName('a.metakey'),
                $db->quoteName('a.metadesc'),
                $db->quoteName('a.created_by'),
                $db->quoteName('a.created_by_alias'),
                $db->quoteName('c.title', 'category_title'),
                $db->quoteName('c.alias', 'category_alias'),
                'CASE WHEN ' . $db->quoteName('a.fulltext') . ' <> ' . $db->quote('')
                    . ' THEN 1 ELSE 0 END AS ' . $db->quoteName('readmore'),
            ]
        )
            ->from($db->quoteName('#__content', 'a'))
            ->join('LEFT', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'));

        // Restrict to a single author's articles via the article <-> author map.
        $authorId = (int) $this->getState('author.id');

        if ($authorId > 0) {
            $query->join(
                'INNER',
                $db->quoteName('#__authorslist_article_map', 'm'),
                $db->quoteName('m.article_id') . ' = ' . $db->quoteName('a.id')
            )
                ->where($db->quoteName('m.author_id') . ' = :authorId')
                ->bind(':authorId', $authorId, ParameterType::INTEGER);
        }

        // Only published articles.
        $query->where($db->quoteName('a.state') . ' = 1');

        // Access level filtering.
        $levels = $user->getAuthorisedViewLevels();
        $query->whereIn($db->quoteName('a.access'), $levels, ParameterType::INTEGER);

        // Publish window.
        $query->where(
            [
                '(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :now1)',
                '(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= :now2)',
            ]
        )
            ->bind(':now1', $now)
            ->bind(':now2', $now);

        // Title search.
        $search = (string) $this->getState('list.filter');

        if ($search !== '') {
            $search = '%' . str_replace(' ', '%', trim($search)) . '%';
            $query->where($db->quoteName('a.title') . ' LIKE :search')
                ->bind(':search', $search);
        }

        // Ordering.
        $orderCol = $this->getState('list.ordering', 'a.publish_up');
        $orderDir = $this->getState('list.direction', 'DESC');

        if (!\in_array($orderCol, $this->filter_fields)) {
            $orderCol = 'a.publish_up';
        }

        if (!\in_array(strtoupper($orderDir), ['ASC', 'DESC'])) {
            $orderDir = 'DESC';
        }

        $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDir));

        return $query;
    }
}
