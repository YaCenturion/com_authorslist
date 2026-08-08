<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Drozdovsky\Component\Authorslist\Site\Helper\RouteHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var \Drozdovsky\Component\Authorslist\Site\View\Author\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('com_authorslist.site', 'com_authorslist/authorslist.css');

$currentAuthorId    = $this->author->id ?? 0;
$currentAuthorAlias = $this->author->alias ?? '';
$selectedRoute      = Route::_(RouteHelper::getAuthorRoute((int) $currentAuthorId, $currentAuthorAlias));

if ($this->params->get('show_author_select', 1) && !empty($this->authorOptions)) {
    $this->getDocument()->addScriptDeclaration(
        'document.getElementById("author-id").addEventListener("change", function () {'
        . ' if (this.value) { window.location.href = this.value; }'
        . ' });'
    );
}
?>
<div class="authorslist">

    <?php if ($this->params->get('show_page_heading')) : ?>
        <h1 class="page-header">
            <?php echo $this->escape($this->params->get('page_heading')); ?>
        </h1>
    <?php endif; ?>

    <?php if ($this->author) : ?>
        <?php if ($this->params->get('show_author_image', 1) && !empty($this->author->image)) : ?>
            <?php $imageUrl = HTMLHelper::cleanImageURL($this->author->image)->url; ?>
            <img
                src="<?php echo htmlspecialchars(Uri::root() . $imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                alt=""
                loading="lazy"
                class="authorslist-image img-fluid mb-3"
            >
        <?php endif; ?>

        <?php if ($this->params->get('show_author_name', 1)) : ?>
            <h2 class="authorslist-name">
                <?php echo $this->escape($this->author->displayName); ?>
            </h2>
        <?php endif; ?>

        <?php if ($this->params->get('show_author_description', 0) && !empty($this->author->description)) : ?>
            <div class="authorslist-description">
                <?php echo HTMLHelper::_('content.prepare', $this->author->description); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($this->params->get('show_author_select', 1) && !empty($this->authorOptions)) : ?>
        <?php
        echo LayoutHelper::render(
            'authorslist.authorselect',
            [
                'options'  => $this->authorOptions,
                'selected' => $selectedRoute,
                'action'   => Route::_('index.php'),
            ]
        );
        ?>
    <?php endif; ?>

    <?php echo $this->loadTemplate('articles'); ?>

</div>
