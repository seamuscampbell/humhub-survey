<?php

use humhub\modules\survey\models\Question;
use yii\helpers\Html;

/* @var $question Question */

$name = 'answers[' . $question->id . ']';
$required = $question->isRequired();
$reqAttr = $required ? ' required' : '';
$allowsOther = method_exists($question, 'allowsOther') ? $question->allowsOther() : false;
$otherLabel = method_exists($question, 'getOtherLabel')
    ? $question->getOtherLabel()
    : Yii::t('SurveyModule.base', 'Other');
?>

<div class="survey-question">
    <p>
        <strong><?= Html::encode($question->question) ?></strong>
        <?php if ($required) : ?>
            <span class="text-danger" title="<?= Yii::t('SurveyModule.base', 'Required') ?>">*</span>
        <?php endif; ?>
    </p>

    <?php if ($question->type === Question::TYPE_SHORT_ANSWER) : ?>
        <input type="text"
               class="form-control"
               name="<?= $name ?>"
               maxlength="255"
               placeholder="<?= Yii::t('SurveyModule.base', 'Your answer') ?>"<?= $reqAttr ?>>

    <?php elseif ($question->type === Question::TYPE_LONG_TEXT) : ?>
        <textarea class="form-control"
                  name="<?= $name ?>"
                  rows="4"
                  maxlength="2000"
                  placeholder="<?= Yii::t('SurveyModule.base', 'Your answer') ?>"<?= $reqAttr ?>></textarea>

    <?php elseif ($question->type === Question::TYPE_DATE) : ?>
        <input type="date"
               class="form-control"
               name="<?= $name ?>"<?= $reqAttr ?>>

    <?php elseif ($question->type === Question::TYPE_TIME) : ?>
        <input type="time"
               class="form-control"
               name="<?= $name ?>"<?= $reqAttr ?>>

    <?php elseif ($question->type === Question::TYPE_MULTIPLE_CHOICE) : ?>
        <?php $radioName = $allowsOther ? ($name . '[selected]') : $name; ?>
        <?php foreach ($question->options as $option) : ?>
            <div class="radio">
                <label>
                    <input type="radio"
                           name="<?= $radioName ?>"
                           value="<?= (int) $option->id ?>"<?= $reqAttr ?>>
                    <?= Html::encode($option->option_text) ?>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($allowsOther) : ?>
            <div class="radio survey-other-option">
                <label>
                    <input type="radio"
                           name="<?= $radioName ?>"
                           value="__other__"<?= $reqAttr ?>>
                    <?= Html::encode($otherLabel) ?>
                </label>
                <input type="text"
                       class="form-control survey-other-input"
                       style="margin-top: 6px; max-width: 360px;"
                       name="<?= $name ?>[other_text]"
                       maxlength="2000"
                       placeholder="<?= Html::encode(Yii::t('SurveyModule.base', 'Please specify...')) ?>">
            </div>
        <?php endif; ?>

    <?php elseif ($question->type === Question::TYPE_CHECKBOXES) : ?>
        <?php foreach ($question->options as $option) : ?>
            <div class="checkbox">
                <label>
                    <input type="checkbox"
                           name="<?= $name ?>[]"
                           value="<?= (int) $option->id ?>">
                    <?= Html::encode($option->option_text) ?>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($allowsOther) : ?>
            <div class="checkbox survey-other-option">
                <label>
                    <input type="checkbox"
                           name="<?= $name ?>[]"
                           value="__other__">
                    <?= Html::encode($otherLabel) ?>
                </label>
                <input type="text"
                       class="form-control survey-other-input"
                       style="margin-top: 6px; max-width: 360px;"
                       name="<?= $name ?>[other_text]"
                       maxlength="2000"
                       placeholder="<?= Html::encode(Yii::t('SurveyModule.base', 'Please specify...')) ?>">
            </div>
        <?php endif; ?>

    <?php elseif ($question->type === Question::TYPE_DROPDOWN) : ?>
        <select class="form-control" name="<?= $name ?>"<?= $reqAttr ?>>
            <option value=""><?= Yii::t('SurveyModule.base', 'Select an option...') ?></option>
            <?php foreach ($question->options as $option) : ?>
                <option value="<?= (int) $option->id ?>"><?= Html::encode($option->option_text) ?></option>
            <?php endforeach; ?>
        </select>

    <?php elseif ($question->type === Question::TYPE_MULTIPLE_CHOICE_GRID || $question->type === Question::TYPE_CHECKBOX_GRID) : ?>
        <?php
        $settings = $question->getSettings();
        $rows = $settings['rows'] ?? [];
        $cols = $settings['columns'] ?? [];
        $isCheckboxGrid = $question->type === Question::TYPE_CHECKBOX_GRID;
        ?>
        <?php if (!empty($rows) && !empty($cols)) : ?>
            <div class="table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead>
                        <tr>
                            <th></th>
                            <?php foreach ($cols as $col) : ?>
                                <th class="text-center"><?= Html::encode($col) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $rowLabel) : ?>
                            <?php $rowInputName = $name . '[' . Html::encode($rowLabel) . ']'; ?>
                            <tr>
                                <td><strong><?= Html::encode($rowLabel) ?></strong></td>
                                <?php foreach ($cols as $colLabel) : ?>
                                    <td class="text-center">
                                        <?php if ($isCheckboxGrid) : ?>
                                            <input type="checkbox"
                                                   name="<?= $rowInputName ?>[]"
                                                   value="<?= Html::encode($colLabel) ?>">
                                        <?php else : ?>
                                            <input type="radio"
                                                   name="<?= $rowInputName ?>"
                                                   value="<?= Html::encode($colLabel) ?>"<?= $reqAttr ?>>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php elseif ($question->type === Question::TYPE_LINEAR_GRID) : ?>
        <?php
        $settings = $question->getSettings();
        $min = (int) ($settings['min'] ?? 1);
        $max = (int) ($settings['max'] ?? 5);
        $minLabel = $settings['min_label'] ?? '';
        $maxLabel = $settings['max_label'] ?? '';
        ?>
        <div class="survey-linear-grid">
            <div class="row">
                <div class="col-xs-3 text-muted small">
                    <?= Html::encode($minLabel) ?>
                </div>
                <div class="col-xs-6 text-center">
                    <?php for ($i = $min; $i <= $max; $i++) : ?>
                        <label class="radio-inline">
                            <input type="radio"
                                   name="<?= $name ?>"
                                   value="<?= $i ?>"<?= $reqAttr ?>>
                            <?= $i ?>
                        </label>
                    <?php endfor; ?>
                </div>
                <div class="col-xs-3 text-right text-muted small">
                    <?= Html::encode($maxLabel) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
