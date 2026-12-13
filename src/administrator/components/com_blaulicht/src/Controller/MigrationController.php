<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

class MigrationController extends BaseController
{
    /**
     * Führt die Migration aus und leitet zur Ergebnisseite zurück.
     */
    public function run(): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_blaulicht')) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_blaulicht&view=migration', false));
            return;
        }

        /** @var \Blaulicht\Component\Blaulicht\Administrator\Model\MigrationModel $model */
        $model = $this->getModel('Migration', 'Administrator');

        $ok = $model->run();

        // Ergebnis in Session speichern für Anzeige nach Redirect
        $session = $this->app->getSession();
        $session->set('blaulicht.migration.result', $ok);
        $session->set('blaulicht.migration.log', $model->log);
        $session->set('blaulicht.migration.counts', $model->counts);

        $msgType = $ok ? 'message' : 'error';
        $msgText = $ok
            ? Text::_('COM_BLAULICHT_MIGRATION_SUCCESS')
            : Text::_('COM_BLAULICHT_MIGRATION_ERROR');

        $this->app->enqueueMessage($msgText, $msgType);
        $this->setRedirect(Route::_('index.php?option=com_blaulicht&view=migration', false));
    }
}
