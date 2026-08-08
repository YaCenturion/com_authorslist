<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper as ArticleRouteHelper;

/** @var \Drozdovsky\Component\Authorslist\Site\View\Author\HtmlView $this */

if (empty($this->link_items)) {
    return;
}
?>
<ul class="list-unstyled">
    <?php foreach ($this->link_items as $item) : ?>
        <li>
            <a href="<?php echo Route::_(ArticleRouteHelper::getArticleRoute($item->slug, $item->catid, $item->language)); ?>">
                <?php echo $this->escape($item->title); ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
