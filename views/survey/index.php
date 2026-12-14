<?php

use humhub\modules\survey\models\Survey;
use humhub\modules\survey\permissions\CreateSurvey;
use yii\helpers\Html;

/* @var $contentContainer \humhub\modules\space\models\Space */
/* @var $surveys Survey[] */

$this->title = Yii::t('SurveyModule.base', 'Surveys');
?>

<div class="panel panel-default survey-index">
    <div class="panel-heading">
        <strong><?= Yii::t('SurveyModule.base', 'Surveys') ?></strong>
        <?php if ($contentContainer->can(CreateSurvey::class)) : ?>
            <?= Html::a(
                Yii::t('SurveyModule.base', 'New survey'),
                $contentContainer->createUrl('/survey/survey/create'),
                ['class' => 'survey-btn survey-btn-primary survey-btn-sm survey-btn-right']
            ) ?>
        <?php endif; ?>
    </div>

    <?php if (empty($surveys)) : ?>
        <div class="panel-body text-center text-muted">
            <?= Yii::t('SurveyModule.base', 'No surveys yet. Ask your members what they think about a decision.') ?>
        </div>
    <?php else : ?>
        <ul class="list-group">
            <?php foreach ($surveys as $survey) : ?>
                <li class="list-group-item">
                    <div class="row">
                        <div class="col-sm-8">
                            <strong>
                                <?= Html::a(
                                    Html::encode($survey->title),
                                    $contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id])
                                ) ?>
                            </strong>
                            <div class="text-muted small">
                                <?= Html::encode($survey->getStatusLabel()) ?>
                                · <?= Yii::t('SurveyModule.base', '{n} answers', ['n' => $survey->getResponseCount()]) ?>
                                <?php if (!empty($survey->end_date)) : ?>
                                    · <?= Yii::t('SurveyModule.base', 'Closes {date}', ['date' => Html::encode($survey->end_date)]) ?>
                                <?php endif; ?>
                                <?php if ((int) $survey->is_anonymous === 1) : ?>
                                    · <?= Yii::t('SurveyModule.base', 'Anonymous') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-sm-4 survey-text-right">
                            <?= Html::a(
                                Yii::t('SurveyModule.base', 'Results'),
                                $contentContainer->createUrl('/survey/survey/results', ['id' => $survey->id]),
                                ['class' => 'survey-btn survey-btn-sm']
                            ) ?>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>