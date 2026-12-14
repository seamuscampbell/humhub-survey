<?php

namespace humhub\modules\survey\models\forms;

use humhub\modules\survey\models\Question;
use Yii;
use yii\base\Model;

/**
 * Collects the survey fields and the question builder from one form.
 */
class SurveyForm extends Model
{
    public $title;
    public $description;
    public $is_anonymous = 0;
    public $end_date;
    public $questions = [];

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'max' => 255],
            [['description'], 'string', 'max' => 5000],
            [['is_anonymous'], 'boolean'],
            [['end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['questions'], 'validateQuestions'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => Yii::t('SurveyModule.base', 'Title'),
            'description' => Yii::t('SurveyModule.base', 'Description'),
            'is_anonymous' => Yii::t('SurveyModule.base', 'Anonymous answers'),
            'end_date' => Yii::t('SurveyModule.base', 'Closing date'),
            'questions' => Yii::t('SurveyModule.base', 'Questions'),
        ];
    }

    public function validateQuestions($attribute)
    {
        $count = 0;
        $validTypes = array_keys(Question::getTypes());

        foreach ((array) $this->questions as $row) {
            $text = trim((string) ($row['question'] ?? ''));

            if ($text === '') {
                continue;
            }

            $count++;
            $type = $row['type'] ?? Question::TYPE_MULTIPLE_CHOICE;

            if (!in_array($type, $validTypes, true)) {
                $this->addError(
                    $attribute,
                    Yii::t('SurveyModule.base', 'Question {n}: unknown question type.', ['n' => $count])
                );
                continue;
            }

            if (in_array($type, [
                Question::TYPE_MULTIPLE_CHOICE,
                Question::TYPE_CHECKBOXES,
                Question::TYPE_DROPDOWN,
            ], true)) {
                if (count($this->parseOptions($row['options'] ?? '')) < 2) {
                    $this->addError(
                        $attribute,
                        Yii::t('SurveyModule.base', 'Question {n} needs at least two answer options.', ['n' => $count])
                    );
                }
            } elseif (in_array($type, [
                Question::TYPE_MULTIPLE_CHOICE_GRID,
                Question::TYPE_CHECKBOX_GRID,
            ], true)) {
                $gridRows = $this->parseOptions($row['grid_rows'] ?? ($row['rows'] ?? ''));
                $gridCols = $this->parseOptions($row['grid_columns'] ?? ($row['columns'] ?? ($row['options'] ?? '')));

                if (count($gridRows) < 1 || count($gridCols) < 1) {
                    $this->addError(
                        $attribute,
                        Yii::t('SurveyModule.base', 'Question {n} grid needs at least one row and one column.', ['n' => $count])
                    );
                }
            } elseif ($type === Question::TYPE_LINEAR_GRID) {
                $min = (int) ($row['scale_min'] ?? 1);
                $max = (int) ($row['scale_max'] ?? 5);

                if ($min >= $max || $min < 0 || $max > 10) {
                    $this->addError(
                        $attribute,
                        Yii::t('SurveyModule.base', 'Question {n} linear scale must have a valid range (e.g. 1 to 5).', ['n' => $count])
                    );
                }
            }
        }

        if ($count === 0) {
            $this->addError($attribute, Yii::t('SurveyModule.base', 'Add at least one question.'));
        }
    }

    /**
     * Splits newline-separated text into a deduplicated list of up to 20 items.
     */
    public function parseOptions($raw): array
    {
        $options = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $raw) as $line) {
            $line = trim($line);

            if ($line === '' || in_array($line, $options, true)) {
                continue;
            }

            $options[] = mb_substr($line, 0, 255);

            if (count($options) >= 20) {
                break;
            }
        }

        return $options;
    }
}
