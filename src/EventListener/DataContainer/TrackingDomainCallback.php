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

namespace Xenbyte\ContaoEtracker\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Xenbyte\ContaoEtracker\Util\Sanitizer;

/**
 * Only allows a plain host name as tracking domain, because the etracker code is
 * loaded from it.
 */
#[AsCallback(table: 'tl_page', target: 'fields.etrackerTrackingDomain.save')]
class TrackingDomainCallback
{
    public function __invoke(mixed $value, DataContainer $dc): string
    {
        $value = trim((string) $value);

        if ('' !== $value && !Sanitizer::isHostname($value)) {
            throw new \RuntimeException($GLOBALS['TL_LANG']['ERR']['etrackerHostname'] ?? 'Please enter a valid host name (e.g. stats.example.com).');
        }

        return strtolower($value);
    }
}
