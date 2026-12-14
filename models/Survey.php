<?php

namespace humhub\modules\survey\models;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\space\models\Space;
use humhub\modules\survey\widgets\WallEntry;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * A survey inside one space.
 *
 * @property int $id
 * @property int $contentcontainer_id
 * @property string $title
 * @property string|null $description
 * @property int $status
 * @property int $is_anonymous
 * @property string|null $end_date
 * @property int|null $created_at
 * @property int|null $created_by
 * @property int|null $updated_at
 * @property int|null $updated_by
 *
 * @property Question[] $questions
 * @property Response[] $responses
 */
class Survey extends ContentActiveRecord
{
    const STATUS_DRAFT = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_CLOSED = 2;

    public $wallEntryClass = WallEntry::class;

    public $autoAddToWall = true;

    public $moduleId = 'survey';

    public static function tableName()
    {
        return 'survey';
    }

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'max' => 255],
            [['description'], 'string', 'max' => 5000],
            [['status'], 'integer'],
            [['is_anonymous'], 'boolean'],
            [['end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['end_date'], 'default', 'value' => null],
            [['contentcontainer_id'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => Yii::t('SurveyModule.base', 'Title'),
            'description' => Yii::t('SurveyModule.base', 'Description'),
            'is_anonymous' => Yii::t('SurveyModule.base', 'Anonymous answers'),
            'end_date' => Yii::t('SurveyModule.base', 'Closing date'),
        ];
    }

    public function getQuestions(): ActiveQuery
    {
        return $this->hasMany(Question::class, ['survey_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getResponses(): ActiveQuery
    {
        return $this->hasMany(Response::class, ['survey_id' => 'id']);
    }

    public function getSpace(): ActiveQuery
    {
        return $this->hasOne(Space::class, ['id' => 'contentcontainer_id']);
    }

    public function getResponseCount(): int
    {
        return (int) $this->getResponses()->count();
    }

    public function hasAnswered($userId): bool
    {
        if (empty($userId)) {
            return false;
        }

        return $this->getResponses()
            ->andWhere(['user_id' => (int) $userId])
            ->exists();
    }

    /**
     * Active, not past its closing date.
     */
    public function isOpen(): bool
    {
        if ((int) $this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        if (!empty($this->end_date) && strtotime($this->end_date . ' 23:59:59') < time()) {
            return false;
        }

        return true;
    }

    public function canAnswer($userId): bool
    {
        return $this->isOpen() && !$this->hasAnswered($userId);
    }

    public function getStatusLabel(): string
    {
        if ((int) $this->status === self::STATUS_DRAFT) {
            return Yii::t('SurveyModule.base', 'Draft');
        }

        if ((int) $this->status === self::STATUS_CLOSED) {
            return Yii::t('SurveyModule.base', 'Closed');
        }

        return $this->isOpen()
            ? Yii::t('SurveyModule.base', 'Open')
            : Yii::t('SurveyModule.base', 'Expired');
    }

    /**
     * Removes questions, options, responses, answers, and linked Content with the survey.
     */
    public function delete()
    {
        $transaction = static::getDb()->beginTransaction();

        try {
            foreach ($this->responses as $response) {
                $response->delete();
            }

            foreach ($this->questions as $question) {
                $question->delete();
            }

            if ($this->content !== null && !$this->content->isNewRecord) {
                $this->content->hardDelete();
            }

            $result = ActiveRecord::delete();
            $transaction->commit();

            return $result;
        } catch (\Exception $exception) {
            $transaction->rollBack();
            throw $exception;
        }
    }
	
	public function getContentName()
    {
        return Yii::t('SurveyModule.base', 'Survey');
    }

    public function getContentDescription()
    {
        return $this->title;
    }
}
