<?php

namespace humhub\modules\survey;

use humhub\modules\space\widgets\Menu;
use humhub\modules\ui\menu\MenuLink;
use Yii;

class Events
{
    /**
     * Adds the "Surveys" entry to the space navigation.
     */
    public static function onSpaceMenuInit($event)
    {
        /** @var Menu $menu */
        $menu = $event->sender;
        $space = $menu->space;

        if (!$space->isMember() || !$space->moduleManager->isEnabled('survey')) {
            return;
        }

        $menu->addEntry(new MenuLink([
            'label' => Yii::t('SurveyModule.base', 'Surveys'),
            'url' => $space->createUrl('/survey/survey'),
            'icon' => 'check-square',
            'sortOrder' => 450,
            'isActive' => Yii::$app->controller !== null
                && Yii::$app->controller->module !== null
                && Yii::$app->controller->module->id === 'survey',
        ]));
    }
}
