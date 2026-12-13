<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Uri\Uri;

/**
 * Validiert den Lizenzschlüssel gegen api.blaulichtkomponente.de
 * und cached das Ergebnis 24 Stunden im Joomla-Cache.
 */
final class LicenseService
{
    private const API_URL    = 'https://www.blaulichtkomponente.de/index.php?option=com_blklicense&task=license.validate&format=json';
    private const CACHE_TTL  = 86400;  // 24h in Sekunden
    private const API_TIMEOUT = 5;     // Sekunden

    /**
     * Gibt den aktuellen Lizenzstatus zurück.
     * Liest den Key aus den Komponenten-Optionen.
     */
    public static function getCurrent(): LicenseInfo
    {
        // Extension-Params direkt aus DB lesen (umgeht Joomla In-Memory Cache)
        $key = self::readKeyFromDb();

        if ($key === '') {
            return LicenseInfo::noKey();
        }

        return self::validate($key);
    }

    /**
     * Erzwingt eine neue Validierung (ignoriert Cache).
     */
    public static function refresh(): LicenseInfo
    {
        $params = ComponentHelper::getParams('com_blaulicht');
        $key    = trim((string) $params->get('license_key', ''));

        if ($key === '') {
            return LicenseInfo::noKey();
        }

        self::clearCache($key);
        return self::validate($key);
    }

    /**
     * Validiert einen beliebigen Key direkt (ohne Cache, für Live-Prüfung).
     */
    public static function validateKey(string $key): LicenseInfo
    {
        if ($key === '') {
            return LicenseInfo::noKey();
        }

        return self::callApi($key);
    }

    /**
     * Prüft ob ein bestimmtes Feature lizenziert ist.
     */
    public static function hasFeature(string $feature): bool
    {
        return self::getCurrent()->hasFeature($feature);
    }

    private static function validate(string $key): LicenseInfo
    {
        $cacheKey = 'lic_' . md5($key);

        // Cache prüfen
        $cached = self::fromCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        // API aufrufen
        $info = self::callApi($key);

        // Gültige Lizenzen 24h cachen, Netzwerkfehler 5 Minuten (kein Dauer-Timeout
        // bei jedem Seitenaufruf). Ungültige Ergebnisse NICHT cachen: Sonst bleibt
        // ein frisch aktivierter Schlüssel bis zum Cache-Ablauf "ungültig".
        if ($info->networkError) {
            self::toCache($cacheKey, $info, 300);
        } elseif ($info->valid) {
            self::toCache($cacheKey, $info, self::CACHE_TTL);
        }

        return $info;
    }

    private static function callApi(string $key): LicenseInfo
    {
        $domain = Uri::getInstance()->getHost();
        $version = '1.0.0';

        try {
            $xml = simplexml_load_file(JPATH_ADMINISTRATOR . '/components/com_blaulicht/blaulicht.xml');
            if ($xml && isset($xml->version)) {
                $version = (string) $xml->version;
            }
        } catch (\Throwable) {}

        $url = self::API_URL . '&' . http_build_query([
            'key'     => $key,
            'domain'  => $domain,
            'version' => $version,
        ]);

        try {
            $http     = HttpFactory::getHttp();
            $response = $http->get($url, ['Accept' => 'application/json'], self::API_TIMEOUT);

            if ($response->code !== 200) {
                return LicenseInfo::invalid('Ungültiger Lizenzschlüssel (HTTP ' . $response->code . ').');
            }

            $data = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
            return LicenseInfo::fromApiResponse($data);

        } catch (\JsonException $e) {
            return LicenseInfo::networkError('Ungültige API-Antwort.');
        } catch (\Throwable $e) {
            return LicenseInfo::networkError();
        }
    }

    private static function fromCache(string $key): ?LicenseInfo
    {
        try {
            $cache = Factory::getCache('com_blaulicht', 'output');
            $cache->setCaching(true);
            $data = $cache->get($key);

            if ($data === false || $data === null) {
                return null;
            }

            return unserialize($data) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function toCache(string $key, LicenseInfo $info, int $ttl): void
    {
        try {
            $cache = Factory::getCache('com_blaulicht', 'output');
            $cache->setCaching(true);
            // Joomla rechnet die Lebensdauer in Minuten
            $cache->setLifeTime(max(1, intdiv($ttl, 60)));
            $cache->store(serialize($info), $key);
        } catch (\Throwable) {}
    }

    private static function clearCache(string $key): void
    {
        try {
            $cache = Factory::getCache('com_blaulicht', 'output');
            $cache->remove('lic_' . md5($key));
        } catch (\Throwable) {}
    }

    private static function readKeyFromDb(): string
    {
        try {
            $db = \Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select($db->quoteName('params'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_blaulicht'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'));
            $raw  = $db->setQuery($query)->loadResult();
            $data = json_decode((string) $raw, true);
            // Joomla speichert params als {"params": {...}} — eine Ebene tiefer
            $inner = $data['params'] ?? $data;
            return trim((string) ($inner['license_key'] ?? ''));
        } catch (\Throwable) {
            return trim((string) ComponentHelper::getParams('com_blaulicht')->get('license_key', ''));
        }
    }
}
