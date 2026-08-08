<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper as ArticleRouteHelper;

/** @var \Drozdovsky\Component\Authorslist\Site\View\Author\HtmlView $this */

$item   = $this->item;
$params = $this->params;

$showTitle         = (bool) $params->get('show_title', 1);
$linkTitles        = (bool) $params->get('link_titles', 1);
$showIntro         = (bool) $params->get('show_intro', 1);
$showCategory      = (bool) $params->get('show_blog_category', 0);
$showPublishDate   = (bool) $params->get('show_publish_date', 0);
$showHits          = (bool) $params->get('show_item_hits', 0);
$showReadmore      = (bool) $params->get('show_readmore', 1);
$showReadmoreTitle = (bool) $params->get('show_readmore_title', 0);
$readmoreLimit     = (int) $params->get('readmore_limit', 1);

$slug          = $item->slug ?? ($item->alias ? ($item->id . ':' . $item->alias) : $item->id);
$link          = Route::_(ArticleRouteHelper::getArticleRoute($slug, $item->catid, $item->language));
$isUnpublished = ((int) $item->state === 0);

// The info block only renders when at least one of its date/hits fields is on;
// the category flag alone is not enough (matches the legacy component's behaviour).
$showInfoBlock = $showPublishDate || $showHits;
?>
<?php if ($showTitle || $isUnpublished) : ?>
    <div class="page-header">
        <?php if ($showTitle) : ?>
            <h2>
                <?php if ($linkTitles) : ?>
                    <a href="<?php echo $link; ?>"><?php echo $this->escape($item->title); ?></a>
                <?php else : ?>
                    <?php echo $this->escape($item->title); ?>
                <?php endif; ?>
            </h2>
        <?php endif; ?>

        <?php if ($isUnpublished) : ?>
            <span class="badge bg-warning system-unpublished"><?php echo Text::_('JUNPUBLISHED'); ?></span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($showInfoBlock) : ?>
    <dl class="article-info text-muted">
        <?php if ($showCategory && !empty($item->category_title)) : ?>
            <dt class="article-info-term visually-hidden"><?php echo Text::_('JCATEGORY'); ?></dt>
            <dd class="article-info-category"><?php echo $this->escape($item->category_title); ?></dd>
        <?php endif; ?>
        <?php if ($showPublishDate) : ?>
            <dd class="article-info-published">
                <?php echo HTMLHelper::_('date', $item->publish_up ?: $item->created, Text::_('DATE_FORMAT_LC3')); ?>
            </dd>
        <?php endif; ?>
        <?php if ($showHits) : ?>
            <dd class="article-info-hits">
                <?php echo Text::_('JGLOBAL_HITS'); ?>: <?php echo (int) $item->hits; ?>
            </dd>
        <?php endif; ?>
    </dl>
<?php endif; ?>

<?php if ($showIntro) : ?>
    <?php $images = json_decode((string) ($item->images ?? '')); ?>
    <?php if (!empty($images->image_intro)) : ?>
        <?php $imageUrl = HTMLHelper::cleanImageURL($images->image_intro)->url; ?>
        <div class="img-intro-<?php echo $this->escape($images->float_intro ?? ''); ?>">
            <img
                src="<?php echo htmlspecialchars(Uri::root() . $imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                alt="<?php echo !empty($images->image_intro_alt) ? $this->escape($images->image_intro_alt) : ''; ?>"
                loading="lazy"
            >
            <?php if (!empty($images->image_intro_caption)) : ?>
                <p class="caption"><?php echo $this->escape($images->image_intro_caption); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php echo $item->introtext; ?>
<?php endif; ?>

<?php if ($showReadmore && !empty($item->readmore)) : ?>
    <p class="readmore">
        <a class="btn btn-secondary" href="<?php echo $link; ?>">
            <?php if ($showReadmoreTitle) : ?>
                <?php echo Text::sprintf('COM_AUTHORSLIST_READ_MORE_TITLE', HTMLHelper::_('string.truncate', $item->title, $readmoreLimit, true, false)); ?>
            <?php else : ?>
                <?php echo Text::_('COM_AUTHORSLIST_READ_MORE'); ?>
            <?php endif; ?>
        </a>
    </p>
<?php endif; ?>
