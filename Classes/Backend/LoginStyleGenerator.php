<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Backend;

use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Builds the backend login stylesheet (transparent form, color, radius, random background image)
 * from the extension configuration.
 *
 * Called on the login page only (EventListener\LoginStyleListener). The CSS is written to
 * public/typo3temp/assets/ (never into the extension itself), under a name holding a hash of its
 * content: on later requests only the existence of the file is checked. A CSS file, not inline
 * styles, so the backend Content-Security-Policy needs no nonce.
 */
final class LoginStyleGenerator
{
    private const CSS_FOLDER = 'typo3temp/assets/css/rt_pages_tree_icons/';
    private const DEFAULT_RANDOM_IMAGE_URL = 'https://picsum.photos/1440/900/';
    private const MIN_OPACITY_FOR_SCHEME = 0.5;

    /**
     * Path of the login stylesheet relative to the public folder, null when no option needs one
     */
    public static function stylesheet(): ?string
    {
        try {
            $extConf = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('rt_pages_tree_icons');
        } catch (ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException) {
            return null;
        }
        if (!is_array($extConf)) {
            return null;
        }

        $transparent = (string)($extConf['backLoginFormTransparent'] ?? '0') === '1';
        $random = (string)($extConf['backLoginRandomImage'] ?? '0') === '1';
        if (!$transparent && !$random) {
            return null;
        }

        $css = self::buildCss($extConf, $transparent, $random);
        $file = self::CSS_FOLDER . 'login-' . substr(md5($css), 0, 12) . '.css';
        $absoluteFile = Environment::getPublicPath() . '/' . $file;
        if (!is_file($absoluteFile)) {
            GeneralUtility::mkdir_deep(dirname($absoluteFile));
            // Remove the files of earlier settings
            foreach (glob(dirname($absoluteFile) . '/login-*.css') ?: [] as $oldFile) {
                @unlink($oldFile);
            }
            GeneralUtility::writeFile($absoluteFile, $css);
        }

        return $file;
    }

    /**
     * @param array<string, mixed> $extConf
     */
    private static function buildCss(array $extConf, bool $transparent, bool $random): string
    {
        $styles = [];
        $opacity = 1.0;
        if ($transparent) {
            $opacity = (float)(($extConf['backLoginFormOpacity'] ?? '') ?: '0.5');
        }

        if ($random) {
            $url = trim((string)($extConf['randomImageUrl'] ?? '')) ?: self::DEFAULT_RANDOM_IMAGE_URL;
            $url = str_replace(['"', '\\', "\n", "\r"], '', $url);
            $styles[] = ".typo3-login {\n    background-image: url(\"$url\") !important;\n}";
        }

        // Colour of the card background, when the extension sets one
        $cardColor = null;
        if ($opacity !== 1.0) {
            $cardColor = [255, 255, 255];
            $styles[] = ".card.card-login {\n    background-color: rgba(255, 255, 255, $opacity) !important;\n    padding:15px;\n}";
        }

        if ((string)($extConf['backLoginFormBorder'] ?? '1') === '0') {
            // TYPO3 v13 also draws a shadow around the card, which shows as an edge on a transparent form
            $styles[] = ".card.card-login {\n    border: none !important;\n    box-shadow: none !important;\n}";
        }

        $radius = (int)(($extConf['backLoginBorderRadius'] ?? '') ?: 3);
        if ($radius !== 3) {
            $styles[] = ".card.card-login {\n    border-radius: {$radius}px !important;\n}";
        }

        $backColor = (string)(($extConf['backLoginBackColor'] ?? '') ?: '#ffffff');
        if (strtolower($backColor) !== '#ffffff' && preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $backColor, $m)) {
            $cardColor = [(int)hexdec($m[1]), (int)hexdec($m[2]), (int)hexdec($m[3])];
            $styles[] = ".card.card-login {\n    background-color: rgba(" . implode(',', $cardColor) . ",$opacity) !important;\n}";
        }

        if ($cardColor !== null && $opacity >= self::MIN_OPACITY_FOR_SCHEME) {
            // TYPO3 v13 switches the text and field colours with the colour scheme (light-dark()):
            // the card follows the scheme that suits its own background, so that the labels and
            // links stay readable on it whatever the backend colour scheme is. Under 50% opacity
            // the background image shows more than the colour: the TYPO3 scheme is kept.
            $scheme = self::isLight($cardColor) ? 'light' : 'dark';
            $styles[] = ".card.card-login {\n    color-scheme: $scheme;\n}";
        }

        return implode("\n", $styles) . "\n";
    }

    /**
     * Whether dark text contrasts more than light text with this colour
     * (WCAG relative luminance above the point where both contrasts are equal).
     *
     * @param array{0: int, 1: int, 2: int} $rgb
     */
    private static function isLight(array $rgb): bool
    {
        $channel = static function (int $value): float {
            $value /= 255;
            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };
        $luminance = 0.2126 * $channel($rgb[0]) + 0.7152 * $channel($rgb[1]) + 0.0722 * $channel($rgb[2]);
        return $luminance > 0.179;
    }
}
