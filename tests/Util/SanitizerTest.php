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

namespace Xenbyte\ContaoEtracker\Tests\Util;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Xenbyte\ContaoEtracker\Util\Sanitizer;

class SanitizerTest extends TestCase
{
    /**
     * Werte aus dem Backend duerfen nicht aus dem JavaScript-String oder dem
     * Script-Element ausbrechen koennen.
     */
    public function testValuesAreEncodedAsSafeJavaScriptStrings(): void
    {
        foreach (self::maliciousValues() as $value) {
            $encoded = Sanitizer::jsString($value);

            $this->assertMatchesRegularExpression('/^"[^"\'<>&\r\n]*"$/', $encoded, $value);
            $this->assertStringNotContainsString('{{', $encoded, $value);
            $this->assertSame($value, json_decode($encoded, false, 512, JSON_THROW_ON_ERROR));
        }
    }

    /**
     * Ein Seitentitel mit abschliessendem Backslash darf den String nicht verlaengern
     * und so den folgenden Wert zu Code machen.
     */
    public function testHeadCodeTemplateEncodesValuesForJavaScript(): void
    {
        $twig = new Environment(new FilesystemLoader(__DIR__.'/../../contao/templates/content_element'), ['autoescape' => 'html']);

        foreach (self::maliciousValues() as $value) {
            $html = $twig->render('etracker_head_code.html.twig', [
                'pagename' => $value,
                'areas' => $value,
                'cdi' => $value,
                'formConversion' => $value,
                'etrackerTrackingDomain' => $value,
                'et_script' => '',
            ]);

            $this->assertSame(1, substr_count($html, '</script>'));

            // Jeder String-Literal muss genau den Originalwert ergeben, darf also weder
            // frueher enden noch in den naechsten Wert hineinreichen
            foreach (['et_proxy_redirect', 'et_pagename', 'et_areas', 'et_cdi'] as $name) {
                $this->assertSame(1, preg_match('/var '.$name.' = ("(?:[^"\\\\\n]|\\\\.)*");/', $html, $match), $name);

                $expected = 'et_proxy_redirect' === $name ? 'https://'.$value : $value;
                $this->assertSame($expected, json_decode($match[1], false, 512, JSON_THROW_ON_ERROR), $name);
            }
        }
    }

    public function testHostnameValidation(): void
    {
        foreach (['stats.example.com', 'STATS.example.com', 'stats.example.com:8443', 'xn--mnchen-3ya.de'] as $valid) {
            $this->assertTrue(Sanitizer::isHostname($valid), $valid);
        }

        foreach (['', 'localhost', 'evil.example/x?', 'evil.example#', '//evil.example', 'evil.example"', '-a.example', 'a.example:abc', 'a b.example'] as $invalid) {
            $this->assertFalse(Sanitizer::isHostname($invalid), $invalid);
        }
    }

    /**
     * @return list<string>
     */
    private static function maliciousValues(): array
    {
        return [
            "a');alert(document.domain);('",
            '</script><img src=x onerror=alert(1)>',
            'News\\',
            ';alert`document.domain`//',
            "line\nbreak",
            '{{env::request}}',
            '{{{{',
        ];
    }
}
