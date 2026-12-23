<?php

declare(strict_types=1);

/**
 * ES6 module import map (replaces the RequireJS modules deprecated in TYPO3 v12),
 * see https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/Backend/JavaScript/ES6/Index.html
 */
return [
    'dependencies' => ['backend', 'core'],
    'imports' => [
        '@syradev/rt-pages-tree-icons/' => 'EXT:rt_pages_tree_icons/Resources/Public/JavaScript/',
    ],
];
