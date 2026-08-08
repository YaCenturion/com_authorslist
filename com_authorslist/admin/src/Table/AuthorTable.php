<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Drozdovsky\Component\Authorslist\Administrator\Table;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Author table class.
 *
 * @since  1.0.0
 */
class AuthorTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    /**
     * Indicates that columns fully support the NULL value in the database.
     *
     * @var    boolean
     * @since  1.0.0
     */
    protected $_supportNullValue = true;

    /**
     * Constructor.
     *
     * @param   DatabaseInterface     $db          Database connector object
     * @param   ?DispatcherInterface  $dispatcher  Event dispatcher for this table
     *
     * @since   1.0.0
     */
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->typeAlias = 'com_authorslist.author';

        parent::__construct('#__authorslist', 'id', $db, $dispatcher);
    }

    /**
     * Overloaded bind function to pre-process the params and metadata fields.
     *
     * @param   array   $array   Named array
     * @param   mixed   $ignore  An optional array or space separated list of properties to ignore while binding.
     *
     * @return  boolean  True on success.
     *
     * @since   1.0.0
     */
    public function bind($array, $ignore = '')
    {
        if (isset($array['params']) && \is_array($array['params'])) {
            $registry         = new Registry($array['params']);
            $array['params']  = (string) $registry;
        }

        if (isset($array['metadata']) && \is_array($array['metadata'])) {
            $registry           = new Registry($array['metadata']);
            $array['metadata']  = (string) $registry;
        }

        return parent::bind($array, $ignore);
    }

    /**
     * Method to compute the default name of the asset.
     * Assets are tracked per author so that individual permission
     * rules can be layered on top of the component-level ACL.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    protected function _getAssetName()
    {
        return 'com_authorslist.author.' . (int) $this->id;
    }

    /**
     * Method to return the title to use for the asset table.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    protected function _getAssetTitle()
    {
        return $this->display_name !== '' ? $this->display_name : $this->name;
    }

    /**
     * Method to get the parent asset id, always the component root for authors.
     *
     * @param   ?Table    $table  A Table object for the asset parent.
     * @param   ?integer  $id     Id to look up
     *
     * @return  integer
     *
     * @since   1.0.0
     */
    protected function _getAssetParentId(?Table $table = null, $id = null)
    {
        $assets = new Asset($this->getDatabase(), $this->getDispatcher());
        $assets->loadByName('com_authorslist');

        return $assets->id ?: parent::_getAssetParentId($table, $id);
    }

    /**
     * Generate a valid, transliterated, URL-safe alias from the display name / name.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function generateAlias()
    {
        if (trim((string) $this->alias) === '') {
            $this->alias = $this->display_name !== '' ? $this->display_name : $this->name;
        }

        $this->alias = ApplicationHelper::stringURLSafe($this->alias, $this->language);

        if (trim(str_replace('-', '', $this->alias)) === '') {
            $this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }

        return $this->alias;
    }

    /**
     * Overloaded check function to ensure data integrity.
     *
     * @return  boolean  True on success.
     *
     * @since   1.0.0
     */
    public function check()
    {
        try {
            parent::check();
        } catch (\Exception $e) {
            $this->setError($e->getMessage());

            return false;
        }

        // Either a linked user account or a fallback name is required.
        if (!(int) $this->user_id && trim((string) $this->name) === '') {
            $this->setError(Text::_('COM_AUTHORSLIST_ERROR_NAME_OR_USER_REQUIRED'));

            return false;
        }

        // Generate a valid, transliterated alias.
        $this->generateAlias();

        // Verify that the alias is unique.
        $table = new self($this->getDatabase(), $this->getDispatcher());

        if ($table->load(['alias' => $this->alias]) && ($table->id != $this->id || $this->id == 0)) {
            $this->setError(Text::_('COM_AUTHORSLIST_ERROR_UNIQUE_ALIAS'));

            if ((int) $table->published === -2) {
                $this->setError(Text::_('COM_AUTHORSLIST_ERROR_UNIQUE_ALIAS_TRASHED'));
            }

            return false;
        }

        if (empty($this->params)) {
            $this->params = '{}';
        }

        if (empty($this->metadata)) {
            $this->metadata = '{}';
        }

        if (empty($this->metakey)) {
            $this->metakey = '';
        }

        if (empty($this->metadesc)) {
            $this->metadesc = '';
        }

        if (empty($this->hits)) {
            $this->hits = 0;
        }

        if (empty($this->version)) {
            $this->version = 1;
        }

        if (!(int) $this->checked_out) {
            $this->checked_out = null;
        }

        if (!(int) $this->checked_out_time) {
            $this->checked_out_time = null;
        }

        return true;
    }

    /**
     * Overridden store method to set audit columns (created/modified).
     *
     * @param   boolean  $updateNulls  True to update fields even if they are null.
     *
     * @return  boolean  True on success.
     *
     * @since   1.0.0
     */
    public function store($updateNulls = true)
    {
        $date = Factory::getDate()->toSql();
        $user = $this->getCurrentUser();

        if ($this->id) {
            // Existing record.
            $this->modified    = $date;
            $this->modified_by = $user->id;
        } else {
            // New record: created/created_by can be pre-set (e.g. batch import), don't overwrite.
            if (!(int) $this->created) {
                $this->created = $date;
            }

            if (empty($this->created_by)) {
                $this->created_by = $user->id;
            }
        }

        return parent::store($updateNulls);
    }

    /**
     * Get the type alias for the content history / tags mapping table.
     *
     * @return  string  The alias as described above
     *
     * @since   1.0.0
     */
    public function getTypeAlias()
    {
        return $this->typeAlias;
    }
}
