<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Administrator\Controller;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Input\Input;
use Joomla\Utilities\ArrayHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Authors list controller class.
 *
 * @since  1.0.0
 */
class AuthorsController extends AdminController
{
    /**
     * Constructor.
     *
     * @param   array                 $config   An optional associative array of configuration settings.
     * @param   ?MVCFactoryInterface  $factory  The factory.
     * @param   ?CMSApplication       $app      The Application for the dispatcher
     * @param   ?Input                $input    Input
     *
     * @since   1.0.0
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);

        $this->registerTask('unfeatured', 'featured');
    }

    /**
     * Proxy for getModel.
     *
     * @param   string  $name    The name of the model.
     * @param   string  $prefix  The prefix for the PHP class name.
     * @param   array   $config  Array of configuration parameters.
     *
     * @return  \Joomla\CMS\MVC\Model\BaseDatabaseModel
     *
     * @since   1.0.0
     */
    public function getModel($name = 'Author', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * Method to toggle the featured setting of a list of authors.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function featured()
    {
        $this->checkToken();

        $ids    = (array) $this->input->get('cid', [], 'int');
        $values = ['featured' => 1, 'unfeatured' => 0];
        $task   = $this->getTask();
        $value  = ArrayHelper::getValue($values, $task, 0, 'int');

        $ids = ArrayHelper::toInteger($ids);
        $ids = array_filter($ids);

        if (empty($ids)) {
            $this->app->enqueueMessage(Text::_('COM_AUTHORSLIST_NO_ITEM_SELECTED'), 'warning');
        } else {
            $db    = $this->getModel()->getDatabase();
            $query = $db->createQuery()
                ->update($db->quoteName('#__authorslist'))
                ->set($db->quoteName('featured') . ' = ' . (int) $value)
                ->whereIn($db->quoteName('id'), $ids);

            try {
                $db->setQuery($query)->execute();
            } catch (\Exception $e) {
                $this->app->enqueueMessage($e->getMessage(), 'warning');
            }
        }

        $this->setRedirect('index.php?option=com_authorslist&view=authors');
    }
}
