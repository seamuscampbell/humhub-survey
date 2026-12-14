<?php

namespace humhub\modules\survey\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * One line per selected option or per written answer.
 *
 * @property int $id
 * @property int $response_id
 * @property int $question_id
 * @property int|null $option_id
 * @property string|null $row_label
 * @property string|null $answer_text
 */
class Answer extends ActiveRecord
{
    public static function tableName()
    {
        return 'survey_answer';
    }

    public function rules()
    {
        return [
            [['response_id', 'question_id'], 'required'],
            [['response_id', 'question_id', 'option_id'], 'integer'],
            [['row_label'], 'string', 'max' => 255],
            [['answer_text'], 'string', 'max' => 2000],
        ];
    }

    public function getResponse(): ActiveQuery
    {
        return $this->hasOne(Response::class, ['id' => 'response_id']);
    }

    public function getQuestion(): ActiveQuery
    {
        return $this->hasOne(Question::class, ['id' => 'question_id']);
    }

    public function getOption(): ActiveQuery
    {
        return $this->hasOne(Option::class, ['id' => 'option_id']);
    }

    /**
     * Selected option text or the written answer.
     */
    public function getDisplayValue(): string
    {
        if (!empty($this->option_id) && $this->option !== null) {
            return $this->option->option_text;
        }

        return (string) $this->answer_text;
    }
}
