<?php

/* @var $model \humhub\modules\survey\models\forms\SurveyForm */
/* @var $contentContainer \humhub\modules\space\models\Space */
/* @var $survey \humhub\modules\survey\models\Survey */

$this->title = Yii::t('SurveyModule.base', 'Edit survey');
?>

<?= $this->render('_form', [
    'model' => $model,
    'contentContainer' => $contentContainer,
    'action' => $contentContainer->createUrl('/survey/survey/edit', ['id' => $survey->id]),
    'submitLabel' => Yii::t('SurveyModule.base', 'Save survey'),
]) ?>