<?php

namespace humhub\modules\survey\permissions;

use humhub\libs\BasePermission;
use humhub\modules\space\models\Space;
use Yii;

/**
 * CreateSurvey Permission
 */
class CreateSurvey extends BasePermission
{
    /**
     * @inheritdoc
     */
    protected $id = 'create_survey';

    /**
     * @inheritdoc
     */
    protected $title = 'Create surveys';

    /**
     * @inheritdoc
     */
    protected $description = 'Allows members to create surveys in this space.';

    /**
     * @inheritdoc
     */
    protected $moduleId = 'survey';

    /**
     * Members, moderators, admins and the owner may start a survey by default.
     *
     * @inheritdoc
     */
    protected $defaultAllowedGroups = [
        Space::USERGROUP_OWNER,
        Space::USERGROUP_ADMIN,
        Space::USERGROUP_MODERATOR,
        Space::USERGROUP_MEMBER,
    ];

    public function __construct($config = [])
    {
        parent::__construct($config);

        $this->title = Yii::t('SurveyModule.base', 'Create surveys');
        $this->description = Yii::t('SurveyModule.base', 'Allows members to create surveys in this space.');
    }
}