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
 * from the extension configuration and registers it as a backend stylesheet.
 *
 * Called from ext_localconf.php. The CSS is written to public/typo3temp/assets/ (never into the
 * extension itself), under a name holding a hash of its content: on later requests only the
 * existence of the file is checked.
 */
final class LoginStyleGenerator
{
    private const CSS_FOLDER = 'typo3temp/assets/css/rt_pages_tree_icons/';
    private const DEFAULT_RANDOM_IMAGE_URL = 'https://picsum.photos/1440/900/';

    public static function register(): void
    {
        try {
            $extConf = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('rt_pages_tree_icons');
        } catch (ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException) {
            return;
        }
        if (!is_array($extConf)) {
            return;
        }

        $transparent = (string)($extConf['backLoginFormTransparent'] ?? '0') === '1';
        $random = (string)($extConf['backLoginRandomImage'] ?? '0') === '1';
        if (!$transparent && !$random) {
            return;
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

        $GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['rt_pages_tree_icons_login'] = $file;
    }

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

        if ($opacity !== 1.0) {
            $styles[] = ".card.card-login {\n    background-color: rgba(255, 255, 255, $opacity) !important;\n    padding:15px;\n}";
        }

        if ((string)($extConf['backLoginFormBorder'] ?? '1') === '0') {
            $styles[] = ".card.card-login {\n    border: none !important;\n}";
        }

        $radius = (int)(($extConf['backLoginBorderRadius'] ?? '') ?: 3);
        if ($radius !== 3) {
            $styles[] = ".card.card-login {\n    border-radius: {$radius}px !important;\n}";
        }

        $backColor = (string)(($extConf['backLoginBackColor'] ?? '') ?: '#ffffff');
        if (strtolower($backColor) !== '#ffffff' && preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $backColor, $m)) {
            [$r, $g, $b] = [hexdec($m[1]), hexdec($m[2]), hexdec($m[3])];
            $styles[] = ".card.card-login {\n    background-color: rgba($r,$g,$b,$opacity) !important;\n}";
        }

        return implode("\n", $styles) . "\n";
    }
}
