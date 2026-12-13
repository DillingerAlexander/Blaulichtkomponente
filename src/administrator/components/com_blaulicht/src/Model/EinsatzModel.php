<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

/**
 * Einzel-Datensatz-Modell für Einsätze (Create / Edit / Delete).
 */
class EinsatzModel extends AdminModel
{
    public $typeAlias = 'com_blaulicht.einsatz';

    public function getTable($name = 'Einsatz', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(
            'com_blaulicht.einsatz',
            'einsatz',
            [
                'control'   => 'jform',
                'load_data' => $loadData,
            ]
        );

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_blaulicht.edit.einsatz.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    /**
     * Gibt den Einsatz-Datensatz inkl. verknüpfter Fahrzeug- und Wachen-IDs zurück.
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item && $item->id) {
            $item->fahrzeug_ids = $this->getEinsatzFahrzeugIds((int) $item->id);
            $item->wachen_ids   = $this->getEinsatzWachenIds((int) $item->id);
            $item->bilder       = $this->getBilder((int) $item->id);
        } else {
            $item->fahrzeug_ids = [];
            $item->wachen_ids   = [];
            $item->bilder       = [];
        }

        return $item;
    }

    /**
     * Speichert den Einsatz inkl. n:m-Relationen für Fahrzeuge und Wachen.
     * fahrzeug_ids/wachen_ids werden direkt aus dem Request gelesen, da Joomla
     * unbekannte Felder beim Form-Filter herausfiltert.
     */
    public function save($data)
    {
        $app    = Factory::getApplication();
        $jform  = $app->getInput()->get('jform', [], 'array');

        $fahrzeugIds = array_map('intval', (array) ($jform['fahrzeug_ids'] ?? []));
        $wachenIds   = array_map('intval', (array) ($jform['wachen_ids'] ?? []));

        if (!parent::save($data)) {
            return false;
        }

        $einsatzId = (int) $this->getState($this->getName() . '.id');

        if ($einsatzId > 0) {
            $this->saveEinsatzFahrzeuge($einsatzId, $fahrzeugIds);
            $this->saveEinsatzWachen($einsatzId, $wachenIds);
        }

        $bilderOrdering = [];
        foreach ((array) ($jform['bilder_ordering'] ?? []) as $bid => $ord) {
            $bilderOrdering[(int) $bid] = (int) $ord;
        }
        if (!empty($bilderOrdering)) {
            $this->saveBilderOrdering($einsatzId, $bilderOrdering);
        }

        return true;
    }

    /**
     * Gibt alle verfügbaren Fahrzeuge zurück (für die Checkbox-Liste im Template).
     */
    public function getAlleFahrzeuge(): array
    {
        $db    = $this->getDatabase();
        $state = 1;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'kurzname', 'funkrufname']))
            ->from($db->quoteName('#__blaulicht_fahrzeuge'))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order($db->quoteName('ordering') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * Gibt alle Alarmstichwörter zurück. Enthält einsatzart_id wenn Migration gelaufen.
     */
    public function getAlleKategorien(): array
    {
        $db     = $this->getDatabase();
        $state  = 1;
        $prefix = $db->getPrefix();
        $table  = $prefix . 'blaulicht_kategorien';

        try {
            $hasCol = (bool) $db->setQuery(
                "SHOW COLUMNS FROM `{$table}` LIKE 'einsatzart_id'"
            )->loadResult();
        } catch (\Exception $e) {
            $hasCol = false;
        }

        $select = $hasCol
            ? $db->quoteName(['id', 'name', 'einsatzart_id'])
            : $db->quoteName(['id', 'name']);

        try {
            $query = $db->getQuery(true)
                ->select($select)
                ->from($db->quoteName('#__blaulicht_kategorien'))
                ->where($db->quoteName('state') . ' = :state')
                ->bind(':state', $state, ParameterType::INTEGER)
                ->order($db->quoteName('name') . ' ASC');

            return $db->setQuery($query)->loadObjectList() ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Gibt alle verfügbaren Wachen zurück (für die Checkbox-Liste im Template).
     */
    public function getAlleWachen(): array
    {
        $db    = $this->getDatabase();
        $state = 1;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'kurzname']))
            ->from($db->quoteName('#__blaulicht_wachen'))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order($db->quoteName('ordering') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    private function getEinsatzFahrzeugIds(int $einsatzId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('fahrzeug_id'))
            ->from($db->quoteName('#__blaulicht_einsatz_fahrzeuge'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER);

        return array_map('intval', $db->setQuery($query)->loadColumn() ?: []);
    }

    private function getEinsatzWachenIds(int $einsatzId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('wache_id'))
            ->from($db->quoteName('#__blaulicht_einsatz_wachen'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER);

        return array_map('intval', $db->setQuery($query)->loadColumn() ?: []);
    }

    private function saveEinsatzFahrzeuge(int $einsatzId, array $fahrzeugIds): void
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__blaulicht_einsatz_fahrzeuge'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        foreach ($fahrzeugIds as $fid) {
            if ($fid <= 0) {
                continue;
            }
            $row = (object) ['einsatz_id' => $einsatzId, 'fahrzeug_id' => $fid, 'besatzung' => 0];
            $db->insertObject('#__blaulicht_einsatz_fahrzeuge', $row);
        }
    }

    private function saveEinsatzWachen(int $einsatzId, array $wachenIds): void
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__blaulicht_einsatz_wachen'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        foreach ($wachenIds as $wid) {
            if ($wid <= 0) {
                continue;
            }
            $row = (object) ['einsatz_id' => $einsatzId, 'wache_id' => $wid];
            $db->insertObject('#__blaulicht_einsatz_wachen', $row);
        }
    }

    public function getBilder(int $einsatzId): array
    {
        if ($einsatzId === 0) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'dateiname', 'beschreibung', 'ordering']))
            ->from($db->quoteName('#__blaulicht_einsatz_bilder'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER)
            ->order($db->quoteName('ordering') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    public function saveBilderOrdering(int $einsatzId, array $ordering): void
    {
        $db = $this->getDatabase();

        foreach ($ordering as $bildId => $ord) {
            $bildId = (int) $bildId;
            $ord    = (int) $ord;

            if ($bildId <= 0) {
                continue;
            }

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__blaulicht_einsatz_bilder'))
                ->set($db->quoteName('ordering') . ' = :ord')
                ->where($db->quoteName('id') . ' = :bid')
                ->where($db->quoteName('einsatz_id') . ' = :eid')
                ->bind(':ord', $ord, ParameterType::INTEGER)
                ->bind(':bid', $bildId, ParameterType::INTEGER)
                ->bind(':eid', $einsatzId, ParameterType::INTEGER);

            $db->setQuery($query)->execute();
        }
    }

    public function uploadBild(int $einsatzId, string $tmpPath, string $originalName, string $beschreibung): object
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new \RuntimeException('Ungültiges Dateiformat. Erlaubt: JPG, PNG, WEBP, GIF.');
        }

        $info = @getimagesize($tmpPath);

        if ($info === false) {
            throw new \RuntimeException('Datei ist kein gültiges Bild.');
        }

        $params    = \Joomla\CMS\Component\ComponentHelper::getParams('com_blaulicht');
        $maxBreite = max(400, (int) $params->get('bild_max_breite', 1920));
        $maxHoehe  = max(300, (int) $params->get('bild_max_hoehe', 1440));
        $qualitaet = min(100, max(40, (int) $params->get('bild_jpeg_qualitaet', 82)));
        $thumbB    = max(100, (int) $params->get('bild_thumb_breite', 600));
        $thumbH    = max(100, (int) $params->get('bild_thumb_hoehe', 450));

        $dir      = JPATH_ROOT . '/images/com_blaulicht/einsatz_' . $einsatzId;
        $thumbDir = $dir . '/thumbs';

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Verzeichnis konnte nicht erstellt werden.');
        }

        if (!is_dir($thumbDir) && !mkdir($thumbDir, 0755, true) && !is_dir($thumbDir)) {
            throw new \RuntimeException('Thumbnail-Verzeichnis konnte nicht erstellt werden.');
        }

        $safeName = preg_replace('/[^a-z0-9._-]/', '_', strtolower($originalName));
        $filename  = uniqid('', true) . '_' . $safeName;
        $target    = $dir . '/' . $filename;
        $thumbPath = $thumbDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $target)) {
            throw new \RuntimeException('Datei konnte nicht gespeichert werden.');
        }

        try {
            $this->processImage($target, $target, $maxBreite, $maxHoehe, $qualitaet);
            $this->processImage($target, $thumbPath, $thumbB, $thumbH, $qualitaet);
        } catch (\Exception $e) {
            if (!is_file($thumbPath)) {
                @copy($target, $thumbPath);
            }
        }

        $db      = $this->getDatabase();
        $qMax    = $db->getQuery(true)
            ->select('MAX(' . $db->quoteName('ordering') . ')')
            ->from($db->quoteName('#__blaulicht_einsatz_bilder'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER);
        $maxOrd   = (int) ($db->setQuery($qMax)->loadResult() ?? 0);
        $ordering = $maxOrd + 1;

        $beschreibung = mb_substr(strip_tags($beschreibung), 0, 255);

        $row = (object) [
            'einsatz_id'   => $einsatzId,
            'dateiname'    => $filename,
            'beschreibung' => $beschreibung,
            'ordering'     => $ordering,
        ];

        $db->insertObject('#__blaulicht_einsatz_bilder', $row, 'id');

        return $row;
    }

    public function deleteBild(int $bildId, int $einsatzId): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('dateiname'))
            ->from($db->quoteName('#__blaulicht_einsatz_bilder'))
            ->where($db->quoteName('id') . ' = :bid')
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':bid', $bildId, ParameterType::INTEGER)
            ->bind(':eid', $einsatzId, ParameterType::INTEGER);

        $dateiname = $db->setQuery($query)->loadResult();

        if (!$dateiname) {
            return;
        }

        $base  = JPATH_ROOT . '/images/com_blaulicht/einsatz_' . $einsatzId . '/';
        $files = [$base . $dateiname, $base . 'thumbs/' . $dateiname];

        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        $q = $db->getQuery(true)
            ->delete($db->quoteName('#__blaulicht_einsatz_bilder'))
            ->where($db->quoteName('id') . ' = :bid')
            ->bind(':bid', $bildId, ParameterType::INTEGER);

        $db->setQuery($q)->execute();
    }

    private function processImage(string $srcPath, string $destPath, int $maxW, int $maxH, int $quality): void
    {
        if (!function_exists('imagecreatefromjpeg')) {
            return;
        }

        $info = getimagesize($srcPath);

        if ($info === false) {
            return;
        }

        [$origW, $origH, $type] = $info;

        $src = match($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($srcPath),
            IMAGETYPE_PNG  => imagecreatefrompng($srcPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($srcPath) : false,
            IMAGETYPE_GIF  => imagecreatefromgif($srcPath),
            default        => false,
        };

        if ($src === false) {
            return;
        }

        $ratio = min($maxW / $origW, $maxH / $origH, 1.0);
        $newW  = max(1, (int) round($origW * $ratio));
        $newH  = max(1, (int) round($origH * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);

        if ($type === IMAGETYPE_PNG) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        } else {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        match($type) {
            IMAGETYPE_JPEG => imagejpeg($dst, $destPath, $quality),
            IMAGETYPE_PNG  => imagepng($dst, $destPath, (int) min(9, (int) round((100 - $quality) / 11))),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($dst, $destPath, $quality) : imagejpeg($dst, $destPath, $quality),
            IMAGETYPE_GIF  => imagegif($dst, $destPath),
            default        => null,
        };

        imagedestroy($src);
        imagedestroy($dst);
    }
}
