<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Uri\Uri;

/** @var \Drozdovsky\Component\Authorslist\Site\View\Author\HtmlView $this */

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
