<?php

namespace humhub\modules\survey\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property int $question_id
 * @property string $option_text
 * @property int $sort_order
 */
class Option extends ActiveRecord
{
    public static function tableName()
    {
        return 'survey_option';
    }

    public function rules()
    {
		return [
			[['question_id', 'option_text'], 'required'],
			[['option_text'], 'string', 'max' => 255],
			[['question_id', 'sort_order'], 'integer'],
    ];
    }

    public function getQuestion(): ActiveQuery
    {
        return $this->hasOne(Question::class, ['id' => 'question_id']);
    }

    public function getAnswers(): ActiveQuery
    {
        return $this->hasMany(Answer::class, ['option_id' => 'id']);
    }

    public function delete()
    {
        foreach ($this->answers as $answer) {
            $answer->delete();
        }

        return parent::delete();
    }
}