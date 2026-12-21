<?php

/**
 * This file is part of the "rt_pages_tree_icons" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2026 Regis TEDONE <syradev@proton.me>, Syradev
 */


/** @var $_EXTKEY */

$EM_CONF[$_EXTKEY] = [
    'title' => 'Pages Tree Icons',
    'description' => 'TYPO3 Pages TreeView SVG icons switcher.',
    'category' => 'be',
    'author' => 'Regis TEDONE',
    'author_email' => 'syradev@proton.me',
    'author_company' => 'Syradev',
    'state' => 'stable',
    'version' => '6.2.0',
    'constraints' => [
        'depends' => [
            'php' => '8.1.0-8.3.99',
            'typo3' => '12.4.0-12.4.99'
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
    'autoload' => [
        'psr-4' => [
            'Syradev\\RtPagesTreeIcons\\' => 'Classes/'
        ],
    ]
];
