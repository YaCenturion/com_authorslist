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
 * @var   array   $options   HTMLHelper::_('select.option', ...) objects: the "select author"
 *                           placeholder followed by one option per published author.
 * @var   string  $selected  The routed URL of the currently selected option.
 * @var   string  $action    The form action URL.
 *
 * The author selection dropdown, shared by the "author" (site/tmpl/author) and
 * "authors" (site/tmpl/authors) views so the markup and behaviour never drift apart.
 * All input arrives via $displayData; this file does not read $this or globals.
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

extract($displayData);

/** @var array  $options */
/** @var string $selected */
/** @var string $action */
?>
<form action="<?php echo htmlspecialchars((string) $action, ENT_QUOTES, 'UTF-8'); ?>" method="post" name="selectForm" id="selectForm" class="mb-3">
    <label class="filter-author-lbl" for="author-id">
        <?php echo Text::_('COM_AUTHORSLIST_AUTHOR_FILTER_LABEL'); ?>
    </label>
    <select id="author-id" name="id" class="form-select">
        <?php echo HTMLHelper::_('select.options', $options, 'value', 'text', $selected); ?>
    </select>
</form>
