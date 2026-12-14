<?php

use humhub\modules\survey\models\Survey;
use yii\helpers\Html;

/* @var $survey Survey */
/* @var $contentContainer \humhub\modules\content\components\ContentContainerActiveRecord */
/* @var $canAnswer bool */
/* @var $responseCount int */

$viewUrl = $contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]);
$resultsUrl = $contentContainer->createUrl('/survey/survey/results', ['id' => $survey->id]);
?>

<div class="survey-wall-entry">
    <div class="clearfix" style="margin-bottom: 8px;">
        <strong style="font-size: 16px;">
            <?= Html::a(Html::encode($survey->title), $viewUrl) ?>
        </strong>
        <span class="label label-default" style="margin-left: 6px;">
            <?= Html::encode($survey->getStatusLabel()) ?>
        </span>
        <span class="text-muted small" style="margin-left: 8px;">
            · <?= Yii::t('SurveyModule.base', '{n} answers', ['n' => $responseCount]) ?>
        </span>
    </div>

    <?php if (!empty($survey->description)) : ?>
        <p style="margin-bottom: 12px;">
            <?= nl2br(Html::encode($survey->description)) ?>
        </p>
    <?php endif; ?>

    <div class="survey-actions">
        <?php if ($canAnswer) : ?>
            <?= Html::a(
                Yii::t('SurveyModule.base', 'Answer survey'),
                $viewUrl,
                ['class' => 'btn btn-primary btn-sm']
            ) ?>
        <?php else : ?>
            <?= Html::a(
                Yii::t('SurveyModule.base', 'View survey'),
                $viewUrl,
                ['class' => 'btn btn-default btn-sm']
            ) ?>
        <?php endif; ?>

        <?= Html::a(
            Yii::t('SurveyModule.base', 'View results'),
            $resultsUrl,
            ['class' => 'btn btn-default btn-sm']
        ) ?>
    </div>
</div>
