<?php

namespace humhub\modules\survey\models;

use humhub\components\ActiveRecord;
use Yii;
use yii\db\ActiveQuery;
use yii\helpers\Json;

/**
 * @property int $id
 * @property int $survey_id
 * @property string $question
 * @property string $type
 * @property int|bool $is_required
 * @property string|null $settings_json
 * @property int $sort_order
 *
 * @property Option[] $options
 * @property Answer[] $answers
 */
class Question extends ActiveRecord
{
    const TYPE_SHORT_ANSWER = 'short_answer';
    const TYPE_LONG_TEXT = 'long_text';
    const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    const TYPE_CHECKBOXES = 'checkboxes';
    const TYPE_DROPDOWN = 'dropdown';
    const TYPE_MULTIPLE_CHOICE_GRID = 'multiple_choice_grid';
    const TYPE_CHECKBOX_GRID = 'checkbox_grid';
    const TYPE_LINEAR_GRID = 'linear_grid';
    const TYPE_DATE = 'date';
    const TYPE_TIME = 'time';

    public static function tableName()
    {
        return 'survey_question';
    }

    public static function getTypes(): array
    {
        return [
            self::TYPE_SHORT_ANSWER => Yii::t('SurveyModule.base', 'Short answer'),
            self::TYPE_LONG_TEXT => Yii::t('SurveyModule.base', 'Long text'),
            self::TYPE_MULTIPLE_CHOICE => Yii::t('SurveyModule.base', 'Multiple choice'),
            self::TYPE_CHECKBOXES => Yii::t('SurveyModule.base', 'Checkboxes'),
            self::TYPE_DROPDOWN => Yii::t('SurveyModule.base', 'Dropdown'),
            self::TYPE_MULTIPLE_CHOICE_GRID => Yii::t('SurveyModule.base', 'Multiple choice grid'),
            self::TYPE_CHECKBOX_GRID => Yii::t('SurveyModule.base', 'Checkbox grid'),
            self::TYPE_LINEAR_GRID => Yii::t('SurveyModule.base', 'Linear grid'),
            self::TYPE_DATE => Yii::t('SurveyModule.base', 'Date'),
            self::TYPE_TIME => Yii::t('SurveyModule.base', 'Time'),
        ];
    }

    public function rules()
    {
        return [
            [['survey_id', 'question', 'type'], 'required'],
            [['question'], 'string', 'max' => 500],
            [['type'], 'in', 'range' => array_keys(self::getTypes())],
            [['is_required'], 'boolean'],
            [['settings_json'], 'string'],
            [['survey_id', 'sort_order'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'question' => Yii::t('SurveyModule.base', 'Question'),
            'type' => Yii::t('SurveyModule.base', 'Question type'),
            'is_required' => Yii::t('SurveyModule.base', 'Required'),
            'sort_order' => Yii::t('SurveyModule.base', 'Sort order'),
        ];
    }

    public function getSurvey(): ActiveQuery
    {
        return $this->hasOne(Survey::class, ['id' => 'survey_id']);
    }

    public function getOptions(): ActiveQuery
    {
        return $this->hasMany(Option::class, ['question_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getAnswers(): ActiveQuery
    {
        return $this->hasMany(Answer::class, ['question_id' => 'id']);
    }

    public function isRequired(): bool
    {
        return (bool) $this->is_required;
    }

    public function usesOptionRecords(): bool
    {
        return in_array($this->type, [
            self::TYPE_MULTIPLE_CHOICE,
            self::TYPE_CHECKBOXES,
            self::TYPE_DROPDOWN,
        ], true);
    }

    public function isGrid(): bool
    {
        return in_array($this->type, [
            self::TYPE_MULTIPLE_CHOICE_GRID,
            self::TYPE_CHECKBOX_GRID,
        ], true);
    }

    public function isLinearGrid(): bool
    {
        return $this->type === self::TYPE_LINEAR_GRID;
    }

    public function isText(): bool
    {
        return in_array($this->type, [
            self::TYPE_SHORT_ANSWER,
            self::TYPE_LONG_TEXT,
            self::TYPE_DATE,
            self::TYPE_TIME,
        ], true);
    }
	
	public function isMultiple(): bool
	{
		return $this->type === self::TYPE_CHECKBOXES;
	}
	
	public function allowsOther(): bool
    {
        if (!in_array($this->type, [self::TYPE_MULTIPLE_CHOICE, self::TYPE_CHECKBOXES], true)) {
            return false;
        }

        $settings = $this->getSettings();

        return !empty($settings['allow_other']);
    }

    public function getOtherLabel(): string
    {
        $settings = $this->getSettings();
        $label = trim((string) ($settings['other_label'] ?? ''));

        return $label !== '' ? $label : Yii::t('SurveyModule.base', 'Other');
    }

    /**
     * Decoded configuration for grid rows/columns or linear scale bounds.
     */
    public function getSettings(): array
    {
        if (empty($this->settings_json)) {
            return [];
        }

        try {
            $decoded = Json::decode($this->settings_json);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function setSettings(array $settings): void
    {
        $this->settings_json = Json::encode($settings);
    }

    public function delete()
    {
        foreach ($this->answers as $answer) {
            $answer->delete();
        }

        foreach ($this->options as $option) {
            $option->delete();
        }

        return parent::delete();
    }
}
