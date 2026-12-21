<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Directive;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Mutation;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\MutationCollection;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\MutationMode;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Scope;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\UriValue;
use TYPO3\CMS\Core\Type\Map;

/**
 * Allows the random login background image (backLoginRandomImage) to load when the
 * backend Content-Security-Policy is enforced. The host of randomImageUrl and its
 * subdomains are allowed, since services such as picsum.photos redirect to a CDN
 * subdomain (fastly.picsum.photos).
 */
$extConf = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['rt_pages_tree_icons'] ?? [];
if ((string)($extConf['backLoginRandomImage'] ?? '0') !== '1') {
    return Map::fromEntries();
}

$url = trim((string)($extConf['randomImageUrl'] ?? '')) ?: 'https://picsum.photos/1440/900/';
$host = parse_url($url, PHP_URL_HOST);
if (!is_string($host) || $host === '') {
    return Map::fromEntries();
}

return Map::fromEntries([
    Scope::backend(),
    new MutationCollection(
        new Mutation(
            MutationMode::Extend,
            Directive::ImgSrc,
            new UriValue($host),
            new UriValue('*.' . $host)
        ),
    ),
]);
