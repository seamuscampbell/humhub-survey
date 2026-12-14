<?php

use humhub\components\Migration;

class m261214_140000_question_types_and_required extends Migration
{
    public function up()
    {
        // Increase type column length slightly for names like multiple_choice_grid
        $this->alterColumn('survey_question', 'type', $this->string(32)->notNull()->defaultValue('multiple_choice'));

        $this->addColumn(
            'survey_question',
            'is_required',
            $this->boolean()->notNull()->defaultValue(0)->after('type')
        );

        $this->addColumn(
            'survey_question',
            'settings_json',
            $this->text()->null()->after('is_required')
        );

        $this->addColumn(
            'survey_answer',
            'row_label',
            $this->string(255)->null()->after('option_id')
        );
    }

    public function down()
    {
        $this->dropColumn('survey_answer', 'row_label');
        $this->dropColumn('survey_question', 'settings_json');
        $this->dropColumn('survey_question', 'is_required');
        $this->alterColumn('survey_question', 'type', $this->string(20)->notNull()->defaultValue('single'));
    }
}
