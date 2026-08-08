<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Administrator\View\Authors;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Drozdovsky\Component\Authorslist\Administrator\Model\AuthorsModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * View class for a list of authors.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView
{
    /**
     * An array of items.
     *
     * @var  array
     * @since  1.0.0
     */
    protected $items;

    /**
     * The pagination object.
     *
     * @var  \Joomla\CMS\Pagination\Pagination
     * @since  1.0.0
     */
    protected $pagination;

    /**
     * The model state.
     *
     * @var  \Joomla\Registry\Registry
     * @since  1.0.0
     */
    protected $state;

    /**
     * Form object for search filters.
     *
     * @var    \Joomla\CMS\Form\Form
     * @since  1.0.0
     */
    public $filterForm;

    /**
     * The active search filters.
     *
     * @var    array
     * @since  1.0.0
     */
    public $activeFilters;

    /**
     * The actions the user is authorised to perform.
     *
     * @var    \Joomla\Registry\Registry
     * @since  1.0.0
     */
    protected $canDo;

    /**
     * Is this view an Empty State.
     *
     * @var  boolean
     * @since  1.0.0
     */
    private $isEmptyState = false;

    /**
     * Execute and display a template script.
     *
     * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function display($tpl = null)
    {
        /** @var AuthorsModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->canDo         = ContentHelper::getActions('com_authorslist');

        if (!\count($this->items) && $this->isEmptyState = ($model->getTotal() === 0)) {
            $this->setLayout('emptystate');
        }

        // Add form control fields.
        $this->filterForm
            ->addControlField('task')
            ->addControlField('boxchecked', '0');

        if ($this->getLayout() !== 'modal') {
            $this->addToolbar();

            if (!Multilanguage::isEnabled()) {
                unset($this->activeFilters['language']);
                $this->filterForm->removeField('language', 'filter');
            }
        }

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
        $canDo   = $this->canDo;
        $user    = $this->getCurrentUser();
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_AUTHORSLIST_MANAGER_AUTHORS'), 'users authorslist');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('author.add');
        }

        if (!$this->isEmptyState && ($canDo->get('core.edit.state') || $user->authorise('core.admin'))) {
            /** @var \Joomla\CMS\Toolbar\Button\DropdownButton $dropdown */
            $dropdown = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->toggleSplit(false)
                ->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')
                ->listCheck(true);

            $childBar = $dropdown->getChildToolbar();

            if ($canDo->get('core.edit.state')) {
                $childBar->publish('authors.publish')->listCheck(true);
                $childBar->unpublish('authors.unpublish')->listCheck(true);

                $childBar->standardButton('featured', 'COM_AUTHORSLIST_TOOLBAR_FEATURE')
                    ->task('authors.featured')
                    ->listCheck(true);
                $childBar->standardButton('unfeatured', 'COM_AUTHORSLIST_TOOLBAR_UNFEATURE')
                    ->task('authors.unfeatured')
                    ->listCheck(true);

                $childBar->archive('authors.archive')->listCheck(true);
            }

            if ($user->authorise('core.admin')) {
                $childBar->checkin('authors.checkin')->listCheck(true);
            }

            if ($canDo->get('core.edit.state') && $this->state->get('filter.published') != -2) {
                $childBar->trash('authors.trash')->listCheck(true);
            }

            if ($canDo->get('core.create') && $canDo->get('core.edit') && $canDo->get('core.edit.state')) {
                $childBar->popupButton('batch', 'JTOOLBAR_BATCH')
                    ->popupType('inline')
                    ->textHeader(Text::_('COM_AUTHORSLIST_BATCH_OPTIONS'))
                    ->url('#joomla-dialog-batch')
                    ->modalWidth('800px')
                    ->modalHeight('fit-content')
                    ->listCheck(true);
            }
        }

        if (!$this->isEmptyState && $this->state->get('filter.published') == -2 && $canDo->get('core.delete')) {
            $toolbar->delete('authors.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences('com_authorslist');
        }

        $toolbar->help('Authors');
    }
}
