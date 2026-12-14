<?php

namespace humhub\modules\survey\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;
use yii\db\ActiveQuery;
use yii\behaviors\TimestampBehavior;

/**
 * One submitted survey per member.
 *
 * @property int $id
 * @property int $survey_id
 * @property int|null $user_id
 * @property int|null $created_at
 *
 * @property Answer[] $answers
 */
class Response extends ActiveRecord
{
    public static function tableName()
    {
        return 'survey_response';
    }

    public function rules()
    {
        return [
            [['survey_id'], 'required'],
            [['survey_id', 'user_id'], 'integer'],
        ];
    }

    public function getSurvey(): ActiveQuery
    {
        return $this->hasOne(Survey::class, ['id' => 'survey_id']);
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getAnswers(): ActiveQuery
    {
        return $this->hasMany(Answer::class, ['response_id' => 'id']);
    }

    public function delete()
    {
        foreach ($this->answers as $answer) {
            $answer->delete();
        }

        return parent::delete();
    }
	
	public function behaviors()
	{
		return [
			[
				'class' => TimestampBehavior::class,
				'attributes' => [
					ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
				],
				'value' => static function () {
					return time();
				},
			],
		];
	}
}