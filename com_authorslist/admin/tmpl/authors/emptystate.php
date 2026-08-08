<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Layout\LayoutHelper;

/** @var \Drozdovsky\Component\Authorslist\Administrator\View\Authors\HtmlView $this */

$displayData = [
    'textPrefix' => 'COM_AUTHORSLIST',
    'formURL'    => 'index.php?option=com_authorslist',
    'icon'       => 'icon-users authorslist',

    'controlFields' => $this->filterForm->renderControlFields(),
];

if ($this->canDo->get('core.create')) {
    $displayData['createURL'] = 'index.php?option=com_authorslist&task=author.add';
}

echo LayoutHelper::render('joomla.content.emptystate', $displayData);
