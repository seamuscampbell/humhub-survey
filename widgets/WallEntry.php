<?php

namespace humhub\modules\survey\widgets;

use humhub\modules\content\widgets\stream\WallStreamModuleEntryWidget;
use humhub\modules\survey\models\Survey;
use Yii;

class WallEntry extends WallStreamModuleEntryWidget
{
    public $editRoute = '/survey/survey/edit';

    /**
     * @inheritdoc
     */
    protected function renderContent()
    {
        /** @var Survey $survey */
        $survey = $this->model;
        $contentContainer = $survey->content->container ?? $survey->space;

        return $this->render('@survey/views/wallEntry', [
            'survey' => $survey,
            'contentContainer' => $contentContainer,
            'canAnswer' => $survey->canAnswer(Yii::$app->user->id),
            'responseCount' => $survey->getResponseCount(),
        ]);
    }

    /**
     * @inheritdoc
     */
    protected function getTitle()
    {
        /** @var Survey $survey */
        $survey = $this->model;

        return Yii::t('SurveyModule.base', 'Survey: {title}', [
            'title' => $survey->title,
        ]);
    }
}
