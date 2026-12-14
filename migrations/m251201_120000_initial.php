<?php

use humhub\components\Migration;

class m251201_120000_initial extends Migration
{
    public function up()
    {
        $this->createTable('survey', [
            'id' => $this->primaryKey(),
            'contentcontainer_id' => $this->integer()->notNull(),
            'title' => $this->string(255)->notNull(),
            'description' => $this->text(),
            'status' => $this->smallInteger()->notNull()->defaultValue(1),
            'is_anonymous' => $this->boolean()->notNull()->defaultValue(0),
            'end_date' => $this->date(),
            'created_at' => $this->integer(),
            'created_by' => $this->integer(),
            'updated_at' => $this->integer(),
            'updated_by' => $this->integer(),
        ]);

        $this->createIndex('idx-survey-contentcontainer', 'survey', 'contentcontainer_id');

        $this->createTable('survey_question', [
            'id' => $this->primaryKey(),
            'survey_id' => $this->integer()->notNull(),
            'question' => $this->string(500)->notNull(),
            'type' => $this->string(20)->notNull()->defaultValue('single'),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
        ]);

        $this->addForeignKey(
            'fk-survey_question-survey',
            'survey_question',
            'survey_id',
            'survey',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createTable('survey_option', [
            'id' => $this->primaryKey(),
            'question_id' => $this->integer()->notNull(),
            'option_text' => $this->string(255)->notNull(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
        ]);

        $this->addForeignKey(
            'fk-survey_option-question',
            'survey_option',
            'question_id',
            'survey_question',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createTable('survey_response', [
            'id' => $this->primaryKey(),
            'survey_id' => $this->integer()->notNull(),
            'user_id' => $this->integer(),
            'created_at' => $this->integer(),
        ]);

        $this->createIndex('idx-survey_response-survey', 'survey_response', 'survey_id');
        $this->createIndex('idx-survey_response-user', 'survey_response', 'user_id');

        $this->addForeignKey(
            'fk-survey_response-survey',
            'survey_response',
            'survey_id',
            'survey',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createTable('survey_answer', [
            'id' => $this->primaryKey(),
            'response_id' => $this->integer()->notNull(),
            'question_id' => $this->integer()->notNull(),
            'option_id' => $this->integer(),
            'answer_text' => $this->text(),
        ]);

        $this->createIndex('idx-survey_answer-response', 'survey_answer', 'response_id');
        $this->createIndex('idx-survey_answer-question', 'survey_answer', 'question_id');
        $this->createIndex('idx-survey_answer-option', 'survey_answer', 'option_id');

        $this->addForeignKey(
            'fk-survey_answer-response',
            'survey_answer',
            'response_id',
            'survey_response',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-survey_answer-question',
            'survey_answer',
            'question_id',
            'survey_question',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function down()
    {
        $this->dropTable('survey_answer');
        $this->dropTable('survey_response');
        $this->dropTable('survey_option');
        $this->dropTable('survey_question');
        $this->dropTable('survey');
    }
}