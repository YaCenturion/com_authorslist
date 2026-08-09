<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Layout variables
 * -----------------
 * @var   object[]                            $items       The article rows to render.
 * @var   \Joomla\CMS\Pagination\Pagination    $pagination  The pagination object.
 * @var   \Joomla\Registry\Registry            $state       The Articles list model state
 *                                                          (list.ordering, list.direction, list.filter).
 * @var   \Joomla\Registry\Registry            $params      The view parameters.
 * @var   string                               $action      The form action URL (the current request
 *                                                          URI, so sorting/filtering/paging round-trip
 *                                                          back to the same page).
 *
 * The filter fieldset, sortable article table and pagination, shared by the "author"
 * (site/tmpl/author) and "authors" (site/tmpl/authors) views so the markup and
 * behaviour never drift apart. All input arrives via $displayData; this file does
 * not read $this or globals.
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper as ArticleRouteHelper;

extract($displayData);

/** @var object[]                         $items */
/** @var \Joomla\CMS\Pagination\Pagination $pagination */
/** @var \Joomla\Registry\Registry         $state */
/** @var \Joomla\Registry\Registry         $params */
/** @var string                            $action */

$listOrder = htmlspecialchars((string) $state->get('list.ordering'), ENT_QUOTES, 'UTF-8');
$listDirn  = htmlspecialchars((string) $state->get('list.direction'), ENT_QUOTES, 'UTF-8');

$showDate     = $params->get('list_show_date', 'published');
$showHits     = (bool) $params->get('list_show_hits', 1);
$showCategory = (bool) $params->get('list_show_category', 0);
$linkCategory = (bool) $params->get('link_category', 0);
$showHeadings = (bool) $params->get('show_headings', 1);
$dateFormat   = $params->get('date_format', 'd-m-y');
?>
<form action="<?php echo htmlspecialchars((string) $action, ENT_QUOTES, 'UTF-8'); ?>" method="post" name="adminForm" id="adminForm">

    <?php if ($params->get('filter_field', 1) || $params->get('show_pagination_limit', 1)) : ?>
        <fieldset class="filters d-flex flex-wrap align-items-end gap-3 mb-3">
            <?php if ($params->get('filter_field', 1)) : ?>
                <div class="filter-search">
                    <label class="filter-search-lbl" for="filter-search">
                        <?php echo Text::_('COM_AUTHORSLIST_TITLE_FILTER_LABEL'); ?>
                    </label>
                    <input
                        type="text"
                        name="filter-search"
                        id="filter-search"
                        value="<?php echo htmlspecialchars((string) $state->get('list.filter'), ENT_QUOTES, 'UTF-8'); ?>"
                        class="form-control"
                        title="<?php echo Text::_('COM_AUTHORSLIST_FILTER_SEARCH_DESC'); ?>"
                        onchange="document.getElementById('adminForm').submit();"
                    >
                </div>
            <?php endif; ?>

            <?php if ($params->get('show_pagination_limit', 1)) : ?>
                <div class="display-limit ms-auto">
                    <label for="limit" class="display-limit-lbl">
                        <?php echo Text::_('JGLOBAL_DISPLAY_NUM'); ?>
                    </label>
                    <?php echo $pagination->getLimitBox(); ?>
                </div>
            <?php endif; ?>
        </fieldset>
    <?php endif; ?>

    <?php if (empty($items)) : ?>
        <div class="alert alert-info">
            <?php echo Text::_('COM_AUTHORSLIST_NO_ARTICLES'); ?>
        </div>
    <?php else : ?>
        <table class="table alTable author">
            <caption class="visually-hidden">
                <?php echo Text::_('COM_AUTHORSLIST_PUBLISHED_DATE'); ?>
            </caption>
            <?php if ($showHeadings) : ?>
                <thead>
                    <tr>
                        <th class="list-title" id="tableOrdering">
                            <?php echo HTMLHelper::_('grid.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder, null, 'asc', '', 'adminForm'); ?>
                        </th>
                        <?php if ($showCategory) : ?>
                            <th class="list-category" id="tableOrdering1">
                                <?php echo HTMLHelper::_('grid.sort', 'JCATEGORY', 'category_title', $listDirn, $listOrder, null, 'asc', '', 'adminForm'); ?>
                            </th>
                        <?php endif; ?>
                        <?php if ($showDate && $showDate !== 'none') : ?>
                            <th class="list-date" id="tableOrdering2">
                                <?php
                                $dateField = $showDate === 'created' ? 'a.created' : ($showDate === 'modified' ? 'a.modified' : 'a.publish_up');
                                echo HTMLHelper::_('grid.sort', 'COM_AUTHORSLIST_PUBLISHED_DATE', $dateField, $listDirn, $listOrder, null, 'asc', '', 'adminForm');
                                ?>
                            </th>
                        <?php endif; ?>
                        <?php if ($showHits) : ?>
                            <th class="list-hits" id="tableOrdering4">
                                <?php echo HTMLHelper::_('grid.sort', 'JGLOBAL_HITS', 'a.hits', $listDirn, $listOrder, null, 'asc', '', 'adminForm'); ?>
                            </th>
                        <?php endif; ?>
                    </tr>
                </thead>
            <?php endif; ?>
            <tbody>
                <?php foreach ($items as $i => $article) : ?>
                    <?php
                    $slug = $article->alias ? ($article->id . ':' . $article->alias) : $article->id;

                    switch ($showDate) {
                        case 'created':
                            $displayDate = $article->created;
                            break;
                        case 'modified':
                            $displayDate = $article->modified;
                            break;
                        case 'published':
                        default:
                            $displayDate = $article->publish_up ?: $article->created;
                            break;
                    }
                    ?>
                    <tr class="authorlist-row<?php echo $i % 2; ?>">
                        <td class="list-title">
                            <a href="<?php echo Route::_(ArticleRouteHelper::getArticleRoute($slug, $article->catid, $article->language)); ?>">
                                <?php echo htmlspecialchars((string) $article->title, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </td>
                        <?php if ($showCategory) : ?>
                            <td class="list-category">
                                <?php if ($linkCategory) : ?>
                                    <a href="<?php echo Route::_(ArticleRouteHelper::getCategoryRoute($article->catid, $article->language)); ?>">
                                        <?php echo htmlspecialchars((string) $article->category_title, ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                <?php else : ?>
                                    <?php echo htmlspecialchars((string) $article->category_title, ENT_QUOTES, 'UTF-8'); ?>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($showDate && $showDate !== 'none') : ?>
                            <td class="list-date">
                                <?php echo HTMLHelper::_('date', $displayDate, $dateFormat); ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($showHits) : ?>
                            <td class="list-hits">
                                <?php echo (int) $article->hits; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if (!empty($items)) : ?>
        <?php $showPagination = (int) $params->get('show_pagination', 2); ?>
        <?php if (($showPagination === 1 || $showPagination === 2) && $pagination->pagesTotal > 1) : ?>
            <div class="authorslist-navigation w-100">
                <?php if ($params->get('show_pagination_results', 1)) : ?>
                    <p class="counter float-end pt-3 pe-2">
                        <?php echo $pagination->getPagesCounter(); ?>
                    </p>
                <?php endif; ?>
                <div class="authorslist-pagination">
                    <?php echo $pagination->getPagesLinks(); ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div>
        <input type="hidden" name="filter_order" value="">
        <input type="hidden" name="filter_order_Dir" value="">
        <input type="hidden" name="limitstart" value="">
        <input type="hidden" name="task" value="">
    </div>
</form>
