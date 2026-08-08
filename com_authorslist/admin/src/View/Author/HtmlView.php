<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Administrator\View\Author;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Drozdovsky\Component\Authorslist\Administrator\Model\AuthorModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * HTML View class for editing an author.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The Form object.
     *
     * @var  \Joomla\CMS\Form\Form
     * @since  1.0.0
     */
    protected $form;

    /**
     * The active item.
     *
     * @var  object
     * @since  1.0.0
     */
    protected $item;

    /**
     * The model state.
     *
     * @var  \Joomla\Registry\Registry
     * @since  1.0.0
     */
    protected $state;

    /**
     * The actions the user is authorised to perform.
     *
     * @var    \Joomla\Registry\Registry
     * @since  1.0.0
     */
    protected $canDo;

    /**
     * Array of fieldsets not to display automatically.
     *
     * @var    string[]
     * @since  1.0.0
     */
    public $ignore_fieldsets = ['jmetadata'];

    /**
     * Display the view.
     *
     * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function display($tpl = null)
    {
        /** @var AuthorModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->state = $model->getState();
        $this->canDo = ContentHelper::getActions('com_authorslist');

        $this->form->addControlField('task');

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function addToolbar()
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $user       = $this->getCurrentUser();
        $userId     = $user->id;
        $isNew      = ((int) $this->item->id === 0);
        $checkedOut = !(\is_null($this->item->checked_out) || $this->item->checked_out == $userId);
        $toolbar    = $this->getDocument()->getToolbar();
        $canDo      = $this->canDo;

        ToolbarHelper::title(
            $isNew ? Text::_('COM_AUTHORSLIST_MANAGER_AUTHOR_NEW') : Text::_('COM_AUTHORSLIST_MANAGER_AUTHOR_EDIT'),
            'users authorslist'
        );

        if ($isNew) {
            $toolbar->apply('author.apply');

            $saveGroup = $toolbar->dropdownButton('save-group');
            $saveGroup->configure(
                function (Toolbar $childBar) {
                    $childBar->save('author.save');
                    $childBar->save2new('author.save2new');
                }
            );

            $toolbar->cancel('author.cancel', 'JTOOLBAR_CANCEL');
        } else {
            $itemEditable = $canDo->get('core.edit') || ($canDo->get('core.edit.own') && $this->item->created_by == $userId);

            if (!$checkedOut && $itemEditable) {
                $toolbar->apply('author.apply');
            }

            $saveGroup = $toolbar->dropdownButton('save-group');
            $saveGroup->configure(
                function (Toolbar $childBar) use ($checkedOut, $itemEditable, $canDo) {
                    if (!$checkedOut && $itemEditable) {
                        $childBar->save('author.save');

                        if ($canDo->get('core.create')) {
                            $childBar->save2new('author.save2new');
                        }
                    }

                    if ($canDo->get('core.create')) {
                        $childBar->save2copy('author.save2copy');
                    }
                }
            );

            $toolbar->cancel('author.cancel');
        }

        $toolbar->divider();
        $toolbar->help('Authors:_New_or_Edit');
    }
}
