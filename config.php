<?php

use humhub\modules\space\widgets\Menu;
use humhub\modules\survey\Events;

/**
 * Module registration.
 *
 * HumHub reads this file automatically when the module folder is placed in
 * protected/modules/ and the module is enabled in Administration > Modules.
 * The same array can be copied into protected/config/common.php if you prefer
 * to register the module manually:
 *
 *   'modules' => [
 *       'survey' => [
 *           'class' => 'humhub\modules\survey\Module',
 *       ],
 *   ],
 */
return [
    'id' => 'survey',
    'class' => 'humhub\modules\survey\Module',
    'namespace' => 'humhub\modules\survey',
    'events' => [
        [
            'class' => Menu::class,
            'event' => Menu::EVENT_INIT,
            'callback' => [Events::class, 'onSpaceMenuInit'],
        ],
    ],
];