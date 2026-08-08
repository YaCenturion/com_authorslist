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
use Joomla\CMS\Language\Text;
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

// Arrange the intro items into a grid honouring num_columns / multi_column_order.
$columns = max(1, (int) $this->columns);
$colWidth = (int) floor(12 / $columns);
$rows = [];

if (!empty($this->intro_items)) {
    if ($columns > 1 && (int) $this->params->get('multi_column_order', 0) === 0) {
        // "Down": fill column 1 top-to-bottom before moving to column 2, etc.
        $total         = count($this->intro_items);
        $rowsPerColumn = (int) ceil($total / $columns);
        $rows          = array_fill(0, $rowsPerColumn, array_fill(0, $columns, null));

        foreach (array_values($this->intro_items) as $i => $item) {
            $col                = (int) floor($i / $rowsPerColumn);
            $row                = $i % $rowsPerColumn;
            $rows[$row][$col]   = $item;
        }
    } else {
        // "Across": fill row 1 left-to-right before moving to row 2, etc.
        $rows = array_chunk($this->intro_items, $columns);
    }
}
?>
<div class="blog" id="alBlog">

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
        <form action="<?php echo htmlspecialchars(Route::_('index.php'), ENT_QUOTES, 'UTF-8'); ?>" method="post" name="selectForm" id="selectForm" class="mb-3">
            <label class="filter-author-lbl" for="author-id">
                <?php echo Text::_('COM_AUTHORSLIST_AUTHOR_FILTER_LABEL'); ?>
            </label>
            <select id="author-id" name="id" class="form-select">
                <?php echo HTMLHelper::_('select.options', $this->authorOptions, 'value', 'text', $selectedRoute); ?>
            </select>
        </form>
    <?php endif; ?>

    <?php if (empty($this->lead_items) && empty($this->intro_items) && empty($this->link_items)) : ?>
        <div class="alert alert-info">
            <?php echo Text::_('COM_AUTHORSLIST_NO_ARTICLES'); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($this->lead_items)) : ?>
        <div class="items-leading">
            <?php foreach ($this->lead_items as $item) : ?>
                <div class="item">
                    <?php $this->item = $item; ?>
                    <?php echo $this->loadTemplate('item'); ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($rows as $rowIndex => $rowItems) : ?>
        <div class="items-row cols-<?php echo $columns; ?> row-<?php echo $rowIndex; ?> row">
            <?php foreach ($rowItems as $colIndex => $item) : ?>
                <?php if ($item === null) : ?>
                    <?php continue; ?>
                <?php endif; ?>
                <div class="item column-<?php echo $colIndex + 1; ?> col-md-<?php echo $colWidth; ?>">
                    <?php $this->item = $item; ?>
                    <?php echo $this->loadTemplate('item'); ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <?php if (!empty($this->link_items)) : ?>
        <div class="items-more">
            <?php echo $this->loadTemplate('links'); ?>
        </div>
    <?php endif; ?>

    <?php $showPagination = (int) $this->params->get('show_pagination', 2); ?>
    <?php if (($showPagination === 1 || $showPagination === 2) && $this->pagination->pagesTotal > 1) : ?>
        <div class="authorslist-navigation w-100">
            <?php if ($this->params->get('show_pagination_results', 1)) : ?>
                <p class="counter float-end pt-3 pe-2">
                    <?php echo $this->pagination->getPagesCounter(); ?>
                </p>
            <?php endif; ?>
            <div class="authorslist-pagination">
                <?php echo $this->pagination->getPagesLinks(); ?>
            </div>
        </div>
    <?php endif; ?>

</div>
