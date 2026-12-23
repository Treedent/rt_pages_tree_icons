<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Form\FormDataProvider;

use Syradev\RtPagesTreeIcons\Utility\PageIconRestrictions;
use TYPO3\CMS\Backend\Form\FormDataProviderInterface;

/**
 * Page properties: completes TCEFORM.pages.module.keepItems and removeItems with the default icon and the
 * variants. Otherwise the select box drops the value of a page hidden in menu, or without icon, and
 * saving the page gives it the first icon of the list.
 * See https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/FormEngine/DataCompiling/Index.html
 */
final class PageIconRestrictionsProvider implements FormDataProviderInterface
{
    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    public function addData(array $result): array
    {
        $config = $result['pageTsConfig']['TCEFORM.']['pages.']['module.'] ?? null;
        if (($result['tableName'] ?? '') === 'pages' && is_array($config)) {
            $result['pageTsConfig']['TCEFORM.']['pages.']['module.'] = PageIconRestrictions::fromConfig($config)->applyTo($config);
        }
        return $result;
    }
}
