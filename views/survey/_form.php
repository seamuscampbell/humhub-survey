<?php

use humhub\modules\survey\models\Question;
use yii\helpers\Html;

/* @var $model \humhub\modules\survey\models\forms\SurveyForm */
/* @var $contentContainer \humhub\modules\space\models\Space */
/* @var $action string */
/* @var $submitLabel string */

$defaultRow = [
    'question' => '',
    'type' => Question::TYPE_MULTIPLE_CHOICE,
    'is_required' => 0,
    'options' => '',
];

$rows = $model->questions;

if (empty($rows)) {
    $rows = [$defaultRow];
}
?>

<?= Html::beginForm($action, 'post', ['id' => 'survey-form']) ?>

<div class="panel panel-default">
    <div class="panel-heading">
        <strong><?= Html::encode($this->title) ?></strong>
    </div>
    <div class="panel-body">
        <?php if ($model->hasErrors()) : ?>
            <div class="alert alert-danger"><?= Html::errorSummary($model) ?></div>
        <?php endif; ?>

        <div class="form-group">
            <?= Html::activeLabel($model, 'title', ['class' => 'control-label']) ?>
            <?= Html::activeTextInput($model, 'title', ['class' => 'form-control', 'maxlength' => 255]) ?>
            <div class="text-danger small"><?= Html::error($model, 'title') ?></div>
        </div>

        <div class="form-group">
            <?= Html::activeLabel($model, 'description', ['class' => 'control-label']) ?>
            <?= Html::activeTextarea($model, 'description', ['class' => 'form-control', 'rows' => 3]) ?>
        </div>

        <div class="row">
            <div class="col-sm-6">
                <div class="form-group">
                    <?= Html::activeLabel($model, 'end_date', ['class' => 'control-label']) ?>
                    <?= Html::activeInput('date', $model, 'end_date', ['class' => 'form-control']) ?>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="form-group">
                    <label class="control-label"><?= Yii::t('SurveyModule.base', 'Options') ?></label>
                    <div class="checkbox">
                        <?= Html::activeCheckbox($model, 'is_anonymous', [
                            'label' => Yii::t('SurveyModule.base', 'Answers are anonymous'),
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading">
        <strong><?= Yii::t('SurveyModule.base', 'Questions') ?></strong>
    </div>
    <div class="panel-body">
        <div id="survey-questions">
            <?php foreach ($rows as $index => $row) : ?>
                <?= $this->render('_question', ['index' => $index, 'row' => $row]) ?>
            <?php endforeach; ?>
        </div>

        <button type="button" id="survey-add-question" class="survey-btn survey-btn-sm">
            <?= Yii::t('SurveyModule.base', 'Add question') ?>
        </button>

        <div class="text-danger small"><?= Html::error($model, 'questions') ?></div>
    </div>
</div>

<div class="survey-actions">
    <button type="submit" class="survey-btn survey-btn-primary"><?= Html::encode($submitLabel) ?></button>
    <?= Html::a(
        Yii::t('SurveyModule.base', 'Cancel'),
        $contentContainer->createUrl('/survey/survey'),
        ['class' => 'survey-btn survey-btn-sm']
    ) ?>
</div>

<?= Html::endForm() ?>

<script type="text/template" id="survey-question-template"><?= $this->render('_question', [
    'index' => '__index__',
    'row' => $defaultRow,
]) ?></script>
