<?php

namespace humhub\modules\survey;

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\space\models\Space;
use humhub\modules\survey\models\Survey;
use humhub\modules\survey\permissions\CreateSurvey;
use humhub\modules\survey\permissions\ManageSurvey;

class Module extends ContentContainerModule
{
    public $resourcesPath = 'resources';

    /**
     * Surveys belong to spaces only.
     */
    public function getContentContainerTypes()
    {
        return [Space::class];
    }

    /**
     * Permissions offered inside a space where the module is enabled.
     *
     * The signature must stay compatible with the parent class, otherwise PHP
     * refuses to load the module at all.
     */
    public function getContainerPermissions($contentContainer = null)
    {
        return [
            new CreateSurvey(),
            new ManageSurvey(),
        ];
    }

    /**
     * Remove all surveys when the module is disabled for the whole installation.
     */
    public function disable()
    {
        foreach (Survey::find()->each() as $survey) {
            $survey->delete();
        }

        parent::disable();
    }

    /**
     * Remove the surveys of a single space when the module is disabled there.
     */
    public function disableContentContainer(ContentContainerActiveRecord $contentContainer)
    {
        $surveys = Survey::find()
            ->where(['contentcontainer_id' => $contentContainer->contentcontainer_id])
            ->each();

        foreach ($surveys as $survey) {
            $survey->delete();
        }

        parent::disableContentContainer($contentContainer);
    }
}