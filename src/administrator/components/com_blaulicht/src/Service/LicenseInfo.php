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

/**
 * Unveränderliches Objekt das den aktuellen Lizenzstatus repräsentiert.
 */
final class LicenseInfo
{
    public function __construct(
        public readonly bool    $valid,
        public readonly array   $features,
        public readonly string  $expiresAt,
        public readonly string  $licenseHolder,
        public readonly string  $domain,
        public readonly string  $message,
        public readonly bool    $expired,
        public readonly bool    $networkError,
    ) {}

    public static function fromApiResponse(array $data): self
    {
        $expiresAt = (string) ($data['expires_at'] ?? '');
        $expired   = false;

        if ($expiresAt !== '') {
            $expired = new \DateTimeImmutable($expiresAt) < new \DateTimeImmutable();
        }

        return new self(
            valid:         (bool) ($data['valid'] ?? false) && !$expired,
            features:      (array) ($data['features'] ?? []),
            expiresAt:     $expiresAt,
            licenseHolder: (string) ($data['license_holder'] ?? ''),
            domain:        (string) ($data['domain'] ?? ''),
            message:       (string) ($data['message'] ?? ''),
            expired:       $expired,
            networkError:  false,
        );
    }

    public static function noKey(): self
    {
        return new self(
            valid:         false,
            features:      [],
            expiresAt:     '',
            licenseHolder: '',
            domain:        '',
            message:       'Kein Lizenzschlüssel eingetragen.',
            expired:       false,
            networkError:  false,
        );
    }

    public static function networkError(string $detail = ''): self
    {
        return new self(
            valid:         false,
            features:      [],
            expiresAt:     '',
            licenseHolder: '',
            domain:        '',
            message:       'Lizenzserver nicht erreichbar.' . ($detail ? ' ' . $detail : ''),
            expired:       false,
            networkError:  true,
        );
    }

    public static function invalid(string $message): self
    {
        return new self(
            valid:         false,
            features:      [],
            expiresAt:     '',
            licenseHolder: '',
            domain:        '',
            message:       $message,
            expired:       false,
            networkError:  false,
        );
    }

    public function hasFeature(string $feature): bool
    {
        return $this->valid && in_array($feature, $this->features, true);
    }

    public function daysUntilExpiry(): int
    {
        if ($this->expiresAt === '') {
            return 0;
        }

        $diff = (new \DateTimeImmutable($this->expiresAt))->diff(new \DateTimeImmutable());
        return $this->expired ? -$diff->days : $diff->days;
    }
}
