<?php

use humhub\modules\survey\models\Survey;
use humhub\modules\survey\permissions\ManageSurvey;
use yii\helpers\Html;

/* @var $survey Survey */
/* @var $contentContainer \humhub\modules\space\models\Space */

$this->title = $survey->title;

$userId = Yii::$app->user->id;
$canManage = $contentContainer->can(ManageSurvey::class);
$canAnswer = $survey->canAnswer($userId);
?>

<div class="panel panel-default survey-view">
    <div class="panel-heading">
        <strong><?= Html::encode($survey->title) ?></strong>
        <span class="label label-default"><?= Html::encode($survey->getStatusLabel()) ?></span>
        <?php if ((int) $survey->is_anonymous === 1) : ?>
            <span class="label label-info"><?= Yii::t('SurveyModule.base', 'Anonymous') ?></span>
        <?php endif; ?>
    </div>

    <div class="panel-body">
        <?php if (!empty($survey->description)) : ?>
            <p><?= nl2br(Html::encode($survey->description)) ?></p>
        <?php endif; ?>

        <p class="text-muted small">
            <?= Yii::t('SurveyModule.base', '{n} answers', ['n' => $survey->getResponseCount()]) ?>
            <?php if (!empty($survey->end_date)) : ?>
                · <?= Yii::t('SurveyModule.base', 'Closes {date}', ['date' => Html::encode($survey->end_date)]) ?>
            <?php endif; ?>
        </p>

        <?php if ($canAnswer) : ?>
            <?= Html::beginForm($contentContainer->createUrl('/survey/survey/answer'), 'post', ['class' => 'survey-answer-form']) ?>

            <?= Html::hiddenInput('id', $survey->id) ?>

            <?php foreach ($survey->questions as $question) : ?>
                <?= $this->render('_answer_question', ['question' => $question]) ?>
            <?php endforeach; ?>

            <button type="submit" class="survey-btn survey-btn-primary">
                <?= Yii::t('SurveyModule.base', 'Submit answers') ?>
            </button>

            <?= Html::endForm() ?>
        <?php elseif ($survey->hasAnswered($userId)) : ?>
            <div class="alert alert-info">
                <?= Yii::t('SurveyModule.base', 'You have already answered this survey.') ?>
            </div>
        <?php else : ?>
            <div class="alert alert-warning">
                <?= Yii::t('SurveyModule.base', 'This survey is closed.') ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel-footer">
        <div class="survey-actions">
            <?= Html::a(
                Yii::t('SurveyModule.base', 'Results'),
                $contentContainer->createUrl('/survey/survey/results', ['id' => $survey->id]),
                ['class' => 'survey-btn survey-btn-sm']
            ) ?>

            <?php if ($canManage) : ?>
                <?= Html::a(
                    Yii::t('SurveyModule.base', 'Edit'),
                    $contentContainer->createUrl('/survey/survey/edit', ['id' => $survey->id]),
                    ['class' => 'survey-btn survey-btn-sm']
                ) ?>

                <?= Html::beginForm(
                    $contentContainer->createUrl('/survey/survey/copy', ['id' => $survey->id]),
                    'post',
                    ['class' => 'survey-inline-form']
                ) ?>
                <button type="submit" class="survey-btn survey-btn-sm"><?= Yii::t('SurveyModule.base', 'Copy') ?></button>
                <?= Html::endForm() ?>

                <?php if ((int) $survey->status === Survey::STATUS_CLOSED) : ?>
                    <?= Html::beginForm(
                        $contentContainer->createUrl('/survey/survey/reopen', ['id' => $survey->id]),
                        'post',
                        ['class' => 'survey-inline-form']
                    ) ?>
                    <button type="submit" class="survey-btn survey-btn-sm"><?= Yii::t('SurveyModule.base', 'Reopen') ?></button>
                    <?= Html::endForm() ?>
                <?php else : ?>
                    <?= Html::beginForm(
                        $contentContainer->createUrl('/survey/survey/close', ['id' => $survey->id]),
                        'post',
                        ['class' => 'survey-inline-form']
                    ) ?>
                    <button type="submit" class="survey-btn survey-btn-sm"><?= Yii::t('SurveyModule.base', 'Close') ?></button>
                    <?= Html::endForm() ?>
                <?php endif; ?>

                <?= Html::a(
                    Yii::t('SurveyModule.base', 'Export CSV'),
                    $contentContainer->createUrl('/survey/survey/export', ['id' => $survey->id]),
                    ['class' => 'survey-btn survey-btn-sm']
                ) ?>

                <?= Html::beginForm(
                    $contentContainer->createUrl('/survey/survey/delete', ['id' => $survey->id]),
                    'post',
                    ['class' => 'survey-inline-form']
                ) ?>
                <button type="submit" class="survey-btn survey-btn-sm survey-btn-danger">
                    <?= Yii::t('SurveyModule.base', 'Delete') ?>
                </button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </div>
    </div>
</div>
