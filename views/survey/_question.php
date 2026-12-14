<?php

use humhub\modules\survey\models\Question;
use yii\helpers\Html;

/* @var $index int|string */
/* @var $row array */

$type = $row['type'] ?? Question::TYPE_MULTIPLE_CHOICE;
$isRequired = !empty($row['is_required']);
$name = 'SurveyForm[questions][' . $index . ']';
$gridRows = $row['grid_rows'] ?? ($row['rows'] ?? '');
$gridCols = $row['grid_columns'] ?? ($row['columns'] ?? ($row['options'] ?? ''));
$scaleMin = $row['scale_min'] ?? 1;
$scaleMax = $row['scale_max'] ?? 5;
$scaleMinLabel = $row['scale_min_label'] ?? '';
$scaleMaxLabel = $row['scale_max_label'] ?? '';
$allowOther = !empty($row['allow_other']);
$otherLabel = $row['other_label'] ?? '';

$showOptions = in_array($type, [
    Question::TYPE_MULTIPLE_CHOICE,
    Question::TYPE_CHECKBOXES,
    Question::TYPE_DROPDOWN,
], true);
$showOther = in_array($type, [
    Question::TYPE_MULTIPLE_CHOICE,
    Question::TYPE_CHECKBOXES,
], true);
$showGrid = in_array($type, [
    Question::TYPE_MULTIPLE_CHOICE_GRID,
    Question::TYPE_CHECKBOX_GRID,
], true);
$showLinear = $type === Question::TYPE_LINEAR_GRID;
?>

<div class="survey-question well" data-index="<?= Html::encode($index) ?>">
    <div class="row">
        <div class="col-sm-8">
            <label class="control-label"><?= Yii::t('SurveyModule.base', 'Question') ?></label>
            <input type="text"
                   class="form-control"
                   name="<?= $name ?>[question]"
                   value="<?= Html::encode($row['question'] ?? '') ?>"
                   maxlength="500">
        </div>
        <div class="col-sm-4">
            <label class="control-label"><?= Yii::t('SurveyModule.base', 'Type') ?></label>
            <select class="form-control survey-question-type" name="<?= $name ?>[type]">
                <?php foreach (Question::getTypes() as $value => $label) : ?>
                    <option value="<?= Html::encode($value) ?>"<?= $value === $type ? ' selected' : '' ?>>
                        <?= Html::encode($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="checkbox" style="margin-top: 10px;">
        <label>
            <input type="hidden" name="<?= $name ?>[is_required]" value="0">
            <input type="checkbox" name="<?= $name ?>[is_required]" value="1"<?= $isRequired ? ' checked' : '' ?>>
            <?= Yii::t('SurveyModule.base', 'Required question') ?>
        </label>
    </div>

    <div class="survey-question-options" style="margin-top: 10px;<?= $showOptions ? '' : ' display: none;' ?>">
        <label class="control-label">
            <?= Yii::t('SurveyModule.base', 'Answer options (one per line — for Multiple choice, Checkboxes, and Dropdown)') ?>
        </label>
        <textarea class="form-control"
                  rows="3"
                  name="<?= $name ?>[options]"><?= Html::encode($row['options'] ?? '') ?></textarea>

        <div class="survey-question-other-config" style="margin-top: 10px;<?= $showOther ? '' : ' display: none;' ?>">
            <div class="checkbox">
                <label>
                    <input type="hidden" name="<?= $name ?>[allow_other]" value="0">
                    <input type="checkbox"
                           class="survey-allow-other"
                           name="<?= $name ?>[allow_other]"
                           value="1"<?= $allowOther ? ' checked' : '' ?>>
                    <?= Yii::t('SurveyModule.base', 'Include "Other" with fill-in-the-blank (Multiple choice & Checkboxes)') ?>
                </label>
            </div>
            <div style="max-width: 320px;">
                <label class="control-label"><?= Yii::t('SurveyModule.base', '"Other" label (optional)') ?></label>
                <input type="text"
                       class="form-control"
                       maxlength="100"
                       name="<?= $name ?>[other_label]"
                       placeholder="<?= Html::encode(Yii::t('SurveyModule.base', 'Other')) ?>"
                       value="<?= Html::encode($otherLabel) ?>">
            </div>
        </div>
    </div>

    <div class="row survey-question-grid-config" style="margin-top: 10px;<?= $showGrid ? '' : ' display: none;' ?>">
        <div class="col-sm-6">
            <label class="control-label">
                <?= Yii::t('SurveyModule.base', 'Grid rows (one per line)') ?>
            </label>
            <textarea class="form-control"
                      rows="3"
                      name="<?= $name ?>[grid_rows]"><?= Html::encode($gridRows) ?></textarea>
        </div>
        <div class="col-sm-6">
            <label class="control-label">
                <?= Yii::t('SurveyModule.base', 'Grid columns (one per line)') ?>
            </label>
            <textarea class="form-control"
                      rows="3"
                      name="<?= $name ?>[grid_columns]"><?= Html::encode($gridCols) ?></textarea>
        </div>
    </div>

    <div class="row survey-question-linear-config" style="margin-top: 10px;<?= $showLinear ? '' : ' display: none;' ?>">
        <div class="col-sm-3">
            <label class="control-label"><?= Yii::t('SurveyModule.base', 'Min value') ?></label>
            <input type="number"
                   class="form-control"
                   min="0"
                   max="9"
                   name="<?= $name ?>[scale_min]"
                   value="<?= Html::encode((string) $scaleMin) ?>">
        </div>
        <div class="col-sm-3">
            <label class="control-label"><?= Yii::t('SurveyModule.base', 'Max value') ?></label>
            <input type="number"
                   class="form-control"
                   min="1"
                   max="10"
                   name="<?= $name ?>[scale_max]"
                   value="<?= Html::encode((string) $scaleMax) ?>">
        </div>
        <div class="col-sm-3">
            <label class="control-label"><?= Yii::t('SurveyModule.base', 'Low label (optional)') ?></label>
            <input type="text"
                   class="form-control"
                   maxlength="100"
                   name="<?= $name ?>[scale_min_label]"
                   value="<?= Html::encode($scaleMinLabel) ?>">
        </div>
        <div class="col-sm-3">
            <label class="control-label"><?= Yii::t('SurveyModule.base', 'High label (optional)') ?></label>
            <input type="text"
                   class="form-control"
                   maxlength="100"
                   name="<?= $name ?>[scale_max_label]"
                   value="<?= Html::encode($scaleMaxLabel) ?>">
        </div>
    </div>
</div>
