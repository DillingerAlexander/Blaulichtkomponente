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

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Controller for the FF-Agent XML import feature.
 */
class FfagentController extends BaseController
{
    /**
     * Renders the FF-Agent import view.
     */
    public function display($cachable = false, $urlparams = []): static
    {
        $this->input->set('view', 'ffagent');

        return parent::display($cachable, $urlparams);
    }

    /**
     * Receives uploaded XML files, parses each one, stores the queue in session,
     * then redirects to the standard Einsatz edit form for the first entry.
     */
    public function upload(): void
    {
        $this->checkToken();

        $app     = $this->app;
        $input   = $app->getInput();
        $session = $app->getSession();

        /** @var \Blaulicht\Component\Blaulicht\Administrator\Model\FfagentModel $model */
        $model = $this->getModel('Ffagent', 'Administrator');

        // Joomla normalises multi-file uploads to [{name, error, tmp_name, …}, …].
        // Fall back to raw PHP $_FILES structure if Joomla returns the inverted format.
        $raw = $input->files->get('xmlfiles', [], 'array');

        if (!empty($raw) && isset($raw[0]) && is_array($raw[0])) {
            // Joomla normalised: array of per-file arrays
            $fileList = $raw;
        } elseif (!empty($raw) && isset($raw['name'])) {
            // PHP raw inverted structure
            $fileList = [];
            foreach ((array) $raw['error'] as $i => $err) {
                $fileList[] = [
                    'name'     => $raw['name'][$i]     ?? '',
                    'error'    => $err,
                    'tmp_name' => $raw['tmp_name'][$i] ?? '',
                ];
            }
        } else {
            $fileList = [];
        }

        if (empty($fileList)) {
            $app->enqueueMessage(Text::_('COM_BLAULICHT_FFAGENT_ERROR_NO_XML'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_blaulicht&view=ffagent', false));
            return;
        }

        $parsed = [];

        foreach ($fileList as $file) {
            $err      = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            $tmpPath  = (string) ($file['tmp_name'] ?? '');
            $origName = basename((string) ($file['name'] ?? ''));

            if ($err !== UPLOAD_ERR_OK) {
                continue;
            }

            if (!is_readable($tmpPath)) {
                continue;
            }

            $xmlContent = file_get_contents($tmpPath);

            if ($xmlContent === false || trim($xmlContent) === '') {
                continue;
            }

            try {
                $entries = $model->parseXml($xmlContent, $origName);
                foreach ($entries as $entry) {
                    $parsed[] = $entry;
                }
            } catch (\Throwable $e) {
                $app->enqueueMessage(
                    Text::sprintf('COM_BLAULICHT_FFAGENT_ERROR_PARSE', htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')),
                    'error'
                );
            }
        }

        if (empty($parsed)) {
            $app->enqueueMessage(Text::_('COM_BLAULICHT_FFAGENT_ERROR_NO_XML'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_blaulicht&view=ffagent', false));
            return;
        }

        $session->set('blaulicht.ffagent.queue', $parsed);

        // Ersten Eintrag direkt als Joomla-User-State setzen — das ist der Standard-Joomla-
        // Mechanismus für Form-Vorausfüllung. loadFormData() liest genau diesen Key.
        $first = $parsed[0];
        $app->setUserState('com_blaulicht.edit.einsatz.data', [
            'titel'         => $first['titel']         ?? '',
            'datum_alarm'   => $first['datum_alarm']   ?? '',
            'einsatzort'    => $first['einsatzort']    ?? '',
            'lat'           => $first['lat']           ?? '',
            'lng'           => $first['lng']           ?? '',
            'einsatzart_id' => (int) ($first['einsatzart_id'] ?? 0) ?: null,
            'kategorie_id'  => (int) ($first['kategorie_id']  ?? 0) ?: null,
            'state'         => 1,
        ]);

        $this->setRedirect(
            Route::_('index.php?option=com_blaulicht&view=einsatz&layout=edit&id=0', false)
        );
    }

    /**
     * Clears any pending session queue and redirects to the upload form.
     */
    public function reset(): void
    {
        $session = $this->app->getSession();
        $session->remove('blaulicht.ffagent.queue');
        $this->setRedirect(Route::_('index.php?option=com_blaulicht&view=ffagent', false));
    }
}
