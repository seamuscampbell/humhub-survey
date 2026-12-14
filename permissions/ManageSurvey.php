<?php

namespace humhub\modules\survey\permissions;

use humhub\libs\BasePermission;
use humhub\modules\space\models\Space;
use Yii;

/**
 * ManageSurvey Permission
 */
class ManageSurvey extends BasePermission
{
    /**
     * @inheritdoc
     */
    protected $id = 'manage_survey';

    /**
     * @inheritdoc
     */
    protected $title = 'Manage surveys';

    /**
     * @inheritdoc
     */
    protected $description = 'Allows editing, closing, deleting and exporting surveys in this space.';

    /**
     * @inheritdoc
     */
    protected $moduleId = 'survey';

    /**
     * Editing, closing and exporting stay with moderators and admins by default.
     *
     * @inheritdoc
     */
    protected $defaultAllowedGroups = [
        Space::USERGROUP_OWNER,
        Space::USERGROUP_ADMIN,
        Space::USERGROUP_MODERATOR,
    ];

    public function __construct($config = [])
    {
        parent::__construct($config);

        $this->title = Yii::t('SurveyModule.base', 'Manage surveys');
        $this->description = Yii::t('SurveyModule.base', 'Allows editing, closing, deleting and exporting surveys in this space.');
    }
}