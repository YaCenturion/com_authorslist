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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var \Drozdovsky\Component\Authorslist\Site\View\Authors\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('com_authorslist.site', 'com_authorslist/authorslist.css');

// This view always represents "all authors" (id=0); there is no single author item,
// so unlike the "author" view there is no image/name/description block here.
$selectedRoute = Route::_(RouteHelper::getAuthorRoute(0));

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

    <?php
    echo LayoutHelper::render(
        'authorslist.articles',
        [
            'items'      => $this->items,
            'pagination' => $this->pagination,
            'state'      => $this->state,
            'params'     => $this->params,
            'action'     => Uri::getInstance()->toString(),
        ]
    );
    ?>

</div>
