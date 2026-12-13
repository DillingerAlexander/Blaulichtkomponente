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

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;

/**
 * Controller für die Einzelansicht / Bearbeitung eines Einsatzes.
 */
class EinsatzController extends FormController
{
    /** @var string */
    protected $text_prefix = 'COM_BLAULICHT_EINSATZ';

    /** @var string */
    protected $view_list = 'einsaetze';

    /** @var string */
    protected $view_item = 'einsatz';

    /**
     * After a successful save, pops the next entry from the FF-Agent import queue
     * (if one exists) and redirects to the edit form for the next entry.
     * Apply (save & stay) does not pop the queue.
     */
    public function save($key = null, $urlVar = null): bool
    {
        $result = parent::save($key, $urlVar);

        if ($result && $this->getTask() !== 'apply') {
            $app     = $this->app;
            $session = $app->getSession();
            $queue   = $session->get('blaulicht.ffagent.queue', []);

            if (!empty($queue)) {
                array_shift($queue);

                if (empty($queue)) {
                    $session->remove('blaulicht.ffagent.queue');
                    // Kein weiterer Redirect nötig — parent::save() leitet zur Liste weiter
                } else {
                    $session->set('blaulicht.ffagent.queue', $queue);

                    // Nächsten Eintrag als User-State setzen (Standard-Joomla-Mechanismus)
                    $next = $queue[0];
                    $app->setUserState('com_blaulicht.edit.einsatz.data', [
                        'titel'         => $next['titel']         ?? '',
                        'datum_alarm'   => $next['datum_alarm']   ?? '',
                        'einsatzort'    => $next['einsatzort']    ?? '',
                        'lat'           => $next['lat']           ?? '',
                        'lng'           => $next['lng']           ?? '',
                        'einsatzart_id' => (int) ($next['einsatzart_id'] ?? 0) ?: null,
                        'kategorie_id'  => (int) ($next['kategorie_id']  ?? 0) ?: null,
                        'state'         => 1,
                    ]);

                    $this->setRedirect(
                        Route::_('index.php?option=com_blaulicht&view=einsatz&layout=edit&id=0', false)
                    );
                }
            }
        }

        return $result;
    }

    /**
     * Erstellt den Redirect-Append-String für einen Datensatz.
     *
     * @param   int|null  $recordId  ID des Datensatzes.
     * @param   string    $urlVar    URL-Variable für die ID.
     *
     * @return  string  Query-String-Anhang für den Redirect.
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id'): string
    {
        return '&view=einsatz&layout=edit&' . $urlVar . '=' . (int) $recordId;
    }

    public function uploadBild(): void
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();

        $app->setHeader('Content-Type', 'application/json; charset=utf-8');

        if (!$this->checkToken('post', false)) {
            echo json_encode(['success' => false, 'error' => 'Sicherheitstoken ungültig']);
            $app->close();
            return;
        }

        $einsatzId = $input->getInt('einsatz_id', 0);

        if ($einsatzId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Ungültige Einsatz-ID']);
            $app->close();
            return;
        }

        $files = $input->files->get('bild');

        // Fallback: Joomla Input-Wrapper gibt bei AJAX-Multipart manchmal null zurück
        if (empty($files)) {
            $files = $_FILES['bild'] ?? null; // @phpcs:ignore
        }

        if (empty($files) || (int) ($files['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errCode = (int) ($files['error'] ?? UPLOAD_ERR_NO_FILE);
            $errMsg  = match($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Datei zu groß (PHP-Limit überschritten).',
                UPLOAD_ERR_NO_FILE                        => 'Kein Bild hochgeladen.',
                default                                   => 'Upload-Fehler (Code ' . $errCode . ').',
            };
            echo json_encode(['success' => false, 'error' => $errMsg]);
            $app->close();
            return;
        }

        $beschreibung = $input->getString('beschreibung', '');

        try {
            /** @var \Blaulicht\Component\Blaulicht\Administrator\Model\EinsatzModel $model */
            $model = $this->getModel('Einsatz');
            $row   = $model->uploadBild($einsatzId, $files['tmp_name'], $files['name'], $beschreibung);

            $baseUrl  = \Joomla\CMS\Uri\Uri::root() . 'images/com_blaulicht/einsatz_' . $einsatzId . '/';
            $fullUrl  = $baseUrl . $row->dateiname;
            $thumbUrl = $baseUrl . 'thumbs/' . $row->dateiname;

            echo json_encode([
                'success' => true,
                'bild'    => [
                    'id'           => $row->id,
                    'dateiname'    => $row->dateiname,
                    'beschreibung' => $row->beschreibung,
                    'ordering'     => $row->ordering,
                    'url'       => $fullUrl,
                    'thumb_url' => $thumbUrl,
                ],
            ]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }

        $app->close();
    }

    public function deleteBild(): void
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();

        $app->setHeader('Content-Type', 'application/json; charset=utf-8');

        if (!$this->checkToken('post', false)) {
            echo json_encode(['success' => false, 'error' => 'Sicherheitstoken ungültig']);
            $app->close();
            return;
        }

        $bildId    = $input->getInt('bild_id', 0);
        $einsatzId = $input->getInt('einsatz_id', 0);

        if ($bildId <= 0 || $einsatzId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Ungültige Parameter']);
            $app->close();
            return;
        }

        try {
            $model = $this->getModel('Einsatz');
            $model->deleteBild($bildId, $einsatzId);
            echo json_encode(['success' => true]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }

        $app->close();
    }
}
