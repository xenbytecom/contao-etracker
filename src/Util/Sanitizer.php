<?php

declare(strict_types=1);

/*
 * etracker integration for Contao CMS
 *
 * Copyright (c) 2026 Xenbyte, Stefan Brauner
 *
 * @author     Stefan Brauner <https://www.xenbyte.com>
 * @link       https://github.com/xenbytecom/contao-etracker
 * @license    MIT
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Xenbyte\ContaoEtracker\Util;

final class Sanitizer
{
    /**
     * Encodes a value as a quoted JavaScript string literal for a safe usage within
     * an inline script.
     */
    public static function jsString(string $value): string
    {
        $json = json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);

        // prevent Contao from replacing insert tags within the string
        return str_replace('{{', '{\\u007B', $json);
    }

    /**
     * Checks if the value is a plain host name with an optional port.
     */
    public static function isHostname(string $value): bool
    {
        return 1 === preg_match('/^(?=.{1,253}(?::\d{1,5})?$)[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+(?::\d{1,5})?$/i', $value);
    }
}
