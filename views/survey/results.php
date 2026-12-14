<?php

use humhub\modules\survey\models\Survey;
use humhub\modules\survey\permissions\ManageSurvey;
use yii\helpers\Html;

/* @var $survey Survey */
/* @var $stats array */
/* @var $contentContainer \humhub\modules\space\models\Space */

$this->title = Yii::t('SurveyModule.base', 'Results: {title}', ['title' => $survey->title]);
?>

<div class="panel panel-default survey-results">
    <div class="panel-heading">
        <strong><?= Html::encode($survey->title) ?></strong>
        <span class="text-muted">
            · <?= Yii::t('SurveyModule.base', '{n} answers', ['n' => $survey->getResponseCount()]) ?>
        </span>
    </div>

    <div class="panel-body">
        <?php foreach ($stats as $index => $row) : ?>
            <?php $question = $row['question']; ?>
            <div class="survey-result-question">
                <h4>
                    <?= ($index + 1) . '. ' . Html::encode($question->question) ?>
                    <?php if ($question->isRequired()) : ?>
                        <span class="text-danger" title="<?= Yii::t('SurveyModule.base', 'Required') ?>">*</span>
                    <?php endif; ?>
                </h4>

                <?php if ($question->isText() || $question->isLinearGrid()) : ?>
                    <?php if (empty($row['texts'])) : ?>
                        <p class="text-muted"><?= Yii::t('SurveyModule.base', 'No answers yet.') ?></p>
                    <?php else : ?>
                        <ul class="list-unstyled">
                            <?php foreach ($row['texts'] as $answer) : ?>
                                <li class="well well-sm">
                                    <?= nl2br(Html::encode($answer->answer_text)) ?>
                                    <?php if ((int) $survey->is_anonymous !== 1 && $answer->response !== null && $answer->response->user !== null) : ?>
                                        <span class="text-muted small">
                                            — <?= Html::encode($answer->response->user->displayName) ?>
                                        </span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                <?php elseif (!empty($row['grid'])) : ?>
                    <?php $cols = $question->getSettings()['columns'] ?? []; ?>
                    <p class="text-muted small">
                        <?= Yii::t('SurveyModule.base', '{n} selections', ['n' => $row['total']]) ?>
                    </p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr>
                                    <th><?= Yii::t('SurveyModule.base', 'Row') ?></th>
                                    <?php foreach ($cols as $col) : ?>
                                        <th class="text-center"><?= Html::encode($col) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($row['grid'] as $gridRow) : ?>
                                    <tr>
                                        <td><strong><?= Html::encode($gridRow['row']) ?></strong></td>
                                        <?php foreach ($cols as $col) : ?>
                                            <?php
                                            $cnt = (int) ($gridRow['columns'][$col] ?? 0);
                                            $pct = $gridRow['total'] > 0 ? (int) round($cnt * 100 / $gridRow['total']) : 0;
                                            ?>
                                            <td class="text-center">
                                                <?= $cnt ?> <span class="text-muted small">(<?= $pct ?>%)</span>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else : ?>
                    <p class="text-muted small">
                        <?= Yii::t('SurveyModule.base', '{n} selections', ['n' => $row['total']]) ?>
                    </p>

                    <?php foreach ($row['options'] as $option) : ?>
                        <div class="survey-result-option">
                            <div class="clearfix">
                                <span><?= Html::encode($option['option']->option_text) ?></span>
                                <span class="survey-btn-right text-muted">
                                    <?= (int) $option['count'] ?> · <?= (int) $option['percent'] ?>%
                                </span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" role="progressbar"
                                     style="width: <?= (int) $option['percent'] ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="panel-footer">
        <div class="survey-actions">
            <?= Html::a(
                Yii::t('SurveyModule.base', 'Back to survey'),
                $contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]),
                ['class' => 'survey-btn survey-btn-sm']
            ) ?>

            <?php if ($contentContainer->can(ManageSurvey::class)) : ?>
                <?= Html::a(
                    Yii::t('SurveyModule.base', 'Export CSV'),
                    $contentContainer->createUrl('/survey/survey/export', ['id' => $survey->id]),
                    ['class' => 'survey-btn survey-btn-sm']
                ) ?>
            <?php endif; ?>
        </div>
    </div>
</div>
