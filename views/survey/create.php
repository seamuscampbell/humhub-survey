<?php

/* @var $model \humhub\modules\survey\models\forms\SurveyForm */
/* @var $contentContainer \humhub\modules\space\models\Space */

$this->title = Yii::t('SurveyModule.base', 'New survey');
?>

<?= $this->render('_form', [
    'model' => $model,
    'contentContainer' => $contentContainer,
    'action' => $contentContainer->createUrl('/survey/survey/create'),
    'submitLabel' => Yii::t('SurveyModule.base', 'Create survey'),
]) ?>