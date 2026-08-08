<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Site\Service;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Routing class for com_authorslist.
 *
 * Much simpler than com_content/com_contact: there are no categories, just a
 * flat list view ("authors") and a single-item view ("author").
 *
 * @since  1.0.0
 */
class Router extends RouterView
{
    /**
     * The database.
     *
     * @var    DatabaseInterface
     * @since  1.0.0
     */
    private $db;

    /**
     * Authorslist Component router constructor.
     *
     * NOTE on the $categoryFactory parameter: the core RouterFactory::createRouter()
     * (Joomla\CMS\Component\Router\RouterFactory) always instantiates the router with
     * exactly four positional arguments — (app, menu, categoryFactory, db) — regardless
     * of whether the component actually has categories. Since we have none, our provider
     * never registers a CategoryFactoryInterface, so this arrives as null; it is accepted
     * and ignored purely to keep the positional signature compatible, so that the real
     * $db argument (4th position) lands on $db and not on a truncated 3rd parameter.
     *
     * @param   SiteApplication     $app              The application object.
     * @param   AbstractMenu        $menu             The menu object to work with.
     * @param   mixed               $categoryFactory  Unused; see note above.
     * @param   DatabaseInterface   $db               The database object.
     *
     * @since   1.0.0
     */
    public function __construct(SiteApplication $app, AbstractMenu $menu, $categoryFactory, DatabaseInterface $db)
    {
        $this->db = $db;

        // The "authors" list view is the parent; "author" is a single item nested under it.
        $authors = new RouterViewConfiguration('authors');
        $this->registerView($authors);

        // Note: RouterViewConfiguration exposes setNestable(), not setNested() as one might expect;
        // called explicitly here (even though false is the default) to document the intent.
        $author = new RouterViewConfiguration('author');
        $author->setKey('id')->setParent($authors)->setNestable(false);
        $this->registerView($author);

        parent::__construct($app, $menu);

        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    /**
     * Method to get the segment(s) for an author.
     *
     * @param   string  $id     ID of the author to retrieve the segments for.
     * @param   array   $query  The request that is built right now.
     *
     * @return  array  The segments of this item.
     *
     * @since   1.0.0
     */
    public function getAuthorSegment($id, $query)
    {
        // Already segmented (e.g. "929-krestovskij-most" or the legacy "929:krestovskij-most").
        $id = (string) $id;

        if (strpos($id, '-') !== false || strpos($id, ':') !== false) {
            return [(int) $id => $id];
        }

        $dbquery = $this->db->createQuery();
        $dbquery->select($this->db->quoteName('alias'))
            ->from($this->db->quoteName('#__authorslist'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($dbquery);

        $alias = $this->db->loadResult();

        if ($alias) {
            return [(int) $id => (int) $id . '-' . $alias];
        }

        return [(int) $id => (int) $id];
    }

    /**
     * Method to get the id for an author.
     *
     * @param   string  $segment  Segment to retrieve the ID for.
     * @param   array   $query    The request that is parsed right now.
     *
     * @return  integer  The id of this item.
     *
     * @since   1.0.0
     *
     * NOTE: Do NOT "simplify" this into an alias lookup. The legacy Joomla 3
     * component produced segments like "929:krestovskij-most", Joomla 6
     * produces "929-krestovskij-most", and bare "929" must also keep working
     * for old bookmarks/links. (int) cast on the leading digits handles all
     * three forms identically, which is exactly what we want for URL continuity.
     */
    public function getAuthorId($segment, $query)
    {
        return (int) $segment;
    }
}
