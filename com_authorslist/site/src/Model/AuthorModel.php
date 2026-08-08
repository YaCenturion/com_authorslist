<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Site\Model;

use Drozdovsky\Component\Authorslist\Site\Helper\RouteHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ItemModel;
use Joomla\CMS\Router\Route;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Single item model for an author.
 *
 * Minimal for this stage (site skeleton only). Briefs 2/3 extend this with
 * the author's article list and richer fields.
 *
 * @since  1.0.0
 */
class AuthorModel extends ItemModel
{
    /**
     * The cached item, keyed by id. False means "looked up, does not exist / not published".
     *
     * @var    array
     * @since  1.0.0
     */
    protected $item = [];

    /**
     * Method to auto-populate the model state.
     *
     * Note. Calling getState in this method will result in recursion.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function populateState()
    {
        $app = Factory::getApplication();

        $this->setState('author.id', $app->getInput()->getInt('id'));
        $this->setState('params', $app->getParams());
    }

    /**
     * Method to get an author item.
     *
     * An id of 0 is a legitimate state meaning "all authors" (inherited from
     * the legacy component); it deliberately has no single item to return.
     *
     * @param   integer|null  $pk  The id of the author. Falls back to state if omitted.
     *
     * @return  object|null  The author object with an added displayName property, or null.
     *
     * @since   1.0.0
     */
    public function getItem($pk = null)
    {
        $pk = (int) ($pk !== null ? $pk : $this->getState('author.id'));

        if (isset($this->item[$pk])) {
            return $this->item[$pk] ?: null;
        }

        if ($pk === 0) {
            $this->item[$pk] = false;

            return null;
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery();
        $query->select('a.*')
            ->from($db->quoteName('#__authorslist', 'a'))
            ->where($db->quoteName('a.id') . ' = :id')
            ->where($db->quoteName('a.published') . ' = 1')
            ->bind(':id', $pk, ParameterType::INTEGER);
        $db->setQuery($query);

        $item = $db->loadObject();

        if (!$item) {
            $this->item[$pk] = false;

            return null;
        }

        $item->displayName = $this->resolveDisplayName($item);

        $this->item[$pk] = $item;

        return $item;
    }

    /**
     * Resolve the public display name of an author.
     *
     * Order of precedence: display_name, then the linked user's name, then
     * the fallback name column.
     *
     * @param   object  $item  The raw author row.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function resolveDisplayName($item)
    {
        if (!empty($item->display_name)) {
            return $item->display_name;
        }

        if (!empty($item->user_id)) {
            $db    = $this->getDatabase();
            $query = $db->createQuery();
            $query->select($db->quoteName('name'))
                ->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' = :userId')
                ->bind(':userId', $item->user_id, ParameterType::INTEGER);
            $db->setQuery($query);

            $userName = $db->loadResult();

            if (!empty($userName)) {
                return $userName;
            }
        }

        return (string) $item->name;
    }

    /**
     * Get the options for the author selection dropdown.
     *
     * The public label is resolved in SQL (display_name, falling back to the
     * linked user's name, falling back to the raw name column) so that all
     * ~1400 authors are resolved in a single query instead of one query per
     * author, as resolveDisplayName() would require.
     *
     * @return  array  An array of HTMLHelper::_('select.option', ...) objects.
     *
     * @since   1.0.0
     */
    public function getAuthorOptions()
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery();

        $label = 'COALESCE(NULLIF(' . $db->quoteName('a.display_name') . ', ' . $db->quote('') . ')'
            . ', NULLIF(' . $db->quoteName('u.name') . ', ' . $db->quote('') . ')'
            . ', ' . $db->quoteName('a.name') . ')';

        $query->select(
            [
                $db->quoteName('a.id'),
                $db->quoteName('a.alias'),
                $label . ' AS ' . $db->quoteName('label'),
            ]
        )
            ->from($db->quoteName('#__authorslist', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.user_id'))
            ->where($db->quoteName('a.published') . ' = 1')
            ->order($label . ' ASC');

        $db->setQuery($query);

        $authors = $db->loadObjectList();

        $options   = [];
        $options[] = HTMLHelper::_('select.option', Route::_(RouteHelper::getAuthorRoute(0)), Text::_('COM_AUTHORSLIST_OPTION_SELECT_AUTHOR'));

        foreach ($authors as $author) {
            $options[] = HTMLHelper::_(
                'select.option',
                Route::_(RouteHelper::getAuthorRoute((int) $author->id, $author->alias)),
                $author->label
            );
        }

        return $options;
    }
}
