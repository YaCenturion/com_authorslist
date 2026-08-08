<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Content.authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Drozdovsky\Component\Authorslist\Site\Helper\RouteHelper as AuthorRouteHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * "About the author" block.
 *
 * @var \Drozdovsky\Plugin\Content\Authorslist\Extension\Authorslist $this
 * @var object $author  Author row: id, alias, image, description, displayName
 */
$authorLink = Route::_(AuthorRouteHelper::getAuthorRoute((int) $author->id, $author->alias));
$authorName = htmlspecialchars($author->displayName, ENT_QUOTES, 'UTF-8');
?>
<div class="plg_al_about mt-4">
    <?php if ((int) $this->params->get('show_title', 1)) : ?>
        <h3><?php echo Text::_('PLG_CONTENT_AUTHORSLIST_TITLE_ABOUT_AUTHOR'); ?></h3>
    <?php endif; ?>

    <?php if ((int) $this->params->get('show_image', 0) && $author->image !== '') : ?>
        <div class="plg_al_about__image mb-3">
            <img
                src="<?php echo htmlspecialchars(Uri::root() . ltrim($author->image, '/'), ENT_QUOTES, 'UTF-8'); ?>"
                alt="<?php echo $authorName; ?>"
                class="img-fluid rounded"
            >
        </div>
    <?php endif; ?>

    <h4>
        <?php if ((int) $this->params->get('show_name_link', 1)) : ?>
            <a
                href="<?php echo $authorLink; ?>"
                title="<?php echo htmlspecialchars(Text::sprintf('PLG_CONTENT_AUTHORSLIST_TITLE_VIEW_AUTHOR', $author->displayName), ENT_QUOTES, 'UTF-8'); ?>"
            >
                <?php echo $authorName; ?>
            </a>
        <?php else : ?>
            <?php echo $authorName; ?>
        <?php endif; ?>
    </h4>

    <?php if ((int) $this->params->get('show_desc', 0) && $author->description !== '') :
        $desc  = (string) $author->description;
        $limit = (int) $this->params->get('limit_desc', 0);
        ?>
        <?php if ($limit > 0) : ?>
            <p class="plg_al_about__desc">
                <?php echo htmlspecialchars(HTMLHelper::_('string.truncate', $desc, $limit, true, false), ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php else : ?>
            <?php // No truncation configured: the description is admin-authored rich text, rendered as-is (same convention as other content fields). ?>
            <div class="plg_al_about__desc"><?php echo $desc; ?></div>
        <?php endif; ?>
    <?php endif; ?>
</div>
