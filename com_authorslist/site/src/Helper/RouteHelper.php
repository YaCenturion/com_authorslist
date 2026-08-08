<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Authorslist Component Route Helper.
 *
 * The site is monolingual (ru-RU only), so unlike com_content's RouteHelper
 * there is no Multilanguage/association handling here. The $language
 * parameter is accepted only for call-site compatibility and is ignored.
 *
 * @since  1.0.0
 */
abstract class RouteHelper
{
    /**
     * Get the author route.
     *
     * @param   integer  $id        The id of the author.
     * @param   string   $alias     The alias of the author, if known.
     * @param   string   $language  Ignored; kept for call-site compatibility with com_content-style helpers.
     *
     * @return  string  The author route.
     *
     * @since   1.0.0
     */
    public static function getAuthorRoute($id, $alias = '', $language = 0)
    {
        $link = 'index.php?option=com_authorslist&view=author&id=' . (int) $id;

        if ($alias !== '') {
            $link .= '-' . $alias;
        }

        return $link;
    }
}
