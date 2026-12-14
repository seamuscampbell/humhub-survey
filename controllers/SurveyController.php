<?php

namespace humhub\modules\survey\controllers;

use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\models\Content;
use humhub\modules\survey\models\Answer;
use humhub\modules\survey\models\forms\SurveyForm;
use humhub\modules\survey\models\Option;
use humhub\modules\survey\models\Question;
use humhub\modules\survey\models\Response;
use humhub\modules\survey\models\Survey;
use humhub\modules\survey\permissions\CreateSurvey;
use humhub\modules\survey\permissions\ManageSurvey;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class SurveyController extends ContentContainerController
{
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (Yii::$app->user->isGuest) {
            Yii::$app->user->loginRequired();
            return false;
        }

        $module = $this->module;

        if (Yii::$app->db->getTableSchema('survey') === null && method_exists($module, 'migrate')) {
            $module->migrate();
        }

        Yii::$app->view->registerCssFile($module->getAssetsUrl() . '/css/survey.css');
        Yii::$app->view->registerJsFile($module->getAssetsUrl() . '/js/survey.js');

        return true;
    }

    /**
     * Editing, closing, deleting, copying and exporting need the manage permission.
     */
    protected function requireManage()
    {
        if (!$this->contentContainer->can(ManageSurvey::class)) {
            throw new ForbiddenHttpException(Yii::t('SurveyModule.base', 'You are not allowed to manage surveys in this space.'));
        }
    }

    public function actionIndex()
    {
        $surveys = Survey::find()
            ->where(['contentcontainer_id' => $this->contentContainer->contentcontainer_id])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        return $this->render('index', [
            'contentContainer' => $this->contentContainer,
            'surveys' => $surveys,
        ]);
    }

    public function actionCreate()
    {
        if (!$this->contentContainer->can(CreateSurvey::class)) {
            throw new ForbiddenHttpException(Yii::t('SurveyModule.base', 'You are not allowed to create surveys in this space.'));
        }

        $form = new SurveyForm();

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            $survey = $this->saveSurvey($form);

            if ($survey !== null) {
                $this->view->saved();
                return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]));
            }
        }

        return $this->render('create', [
            'model' => $form,
            'contentContainer' => $this->contentContainer,
        ]);
    }

    public function actionEdit($id)
    {
        $this->requireManage();

        $survey = $this->findSurvey($id);

        $form = new SurveyForm();
        $form->title = $survey->title;
        $form->description = $survey->description;
        $form->is_anonymous = (int) $survey->is_anonymous;
        $form->end_date = $survey->end_date;
        $form->questions = $this->formRows($survey);

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            if ($this->saveSurvey($form, $survey) !== null) {
                $this->view->saved();
                return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]));
            }
        }

        return $this->render('edit', [
            'model' => $form,
            'contentContainer' => $this->contentContainer,
            'survey' => $survey,
        ]);
    }

    public function actionView($id)
    {
        $survey = $this->findSurvey($id);

        return $this->render('view', [
            'survey' => $survey,
            'contentContainer' => $this->contentContainer,
        ]);
    }

    public function actionAnswer()
    {
        $this->forcePostRequest();

        $survey = $this->findSurvey((int) Yii::$app->request->post('id'));
        $userId = Yii::$app->user->id;

        if (!$survey->canAnswer($userId)) {
            $this->view->error(Yii::t('SurveyModule.base', 'You cannot answer this survey.'));
            return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]));
        }

        $answers = (array) Yii::$app->request->post('answers', []);

        foreach ($survey->questions as $question) {
            if (!$question->isRequired()) {
                continue;
            }

            $value = $answers[$question->id] ?? null;

            if (!$this->isQuestionAnswered($question, $value)) {
                $this->view->error(
                    Yii::t('SurveyModule.base', 'Please answer required question: {q}', ['q' => $question->question])
                );
                return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]));
            }
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $response = new Response();
            $response->survey_id = $survey->id;
            $response->user_id = $userId;
            $response->save(false);

            foreach ($survey->questions as $question) {
                $value = $answers[$question->id] ?? null;

                if ($question->isText() || $question->isLinearGrid()) {
                    $text = trim((string) $value);

                    if ($text !== '') {
                        $answer = new Answer();
                        $answer->response_id = $response->id;
                        $answer->question_id = $question->id;
                        $answer->answer_text = mb_substr($text, 0, 2000);
                        $answer->save(false);
                    }

                    continue;
                }

                if ($question->isGrid()) {
                    $settings = $question->getSettings();
                    $allowedRows = $settings['rows'] ?? [];
                    $allowedCols = $settings['columns'] ?? [];
                    $gridInput = (array) $value;

                    if ($question->type === Question::TYPE_MULTIPLE_CHOICE_GRID) {
                        foreach ($gridInput as $rowLabel => $colValue) {
                            $rowLabel = (string) $rowLabel;
                            $colValue = trim((string) $colValue);

                            if (!in_array($rowLabel, $allowedRows, true) || !in_array($colValue, $allowedCols, true)) {
                                continue;
                            }

                            $answer = new Answer();
                            $answer->response_id = $response->id;
                            $answer->question_id = $question->id;
                            $answer->row_label = $rowLabel;
                            $answer->answer_text = $colValue;
                            $answer->save(false);
                        }
                    } else {
                        foreach ($gridInput as $rowLabel => $cols) {
                            $rowLabel = (string) $rowLabel;

                            if (!in_array($rowLabel, $allowedRows, true)) {
                                continue;
                            }

                            foreach ((array) $cols as $colValue) {
                                $colValue = trim((string) $colValue);

                                if (!in_array($colValue, $allowedCols, true)) {
                                    continue;
                                }

                                $answer = new Answer();
                                $answer->response_id = $response->id;
                                $answer->question_id = $question->id;
                                $answer->row_label = $rowLabel;
                                $answer->answer_text = $colValue;
                                $answer->save(false);
                            }
                        }
                    }

                    continue;
                }

                $otherText = '';
                $selectedItems = [];

                if (is_array($value)) {
                    $otherText = trim((string) ($value['other_text'] ?? ''));

                    if ($question->type === Question::TYPE_MULTIPLE_CHOICE) {
                        if (isset($value['selected'])) {
                            $selectedItems = [$value['selected']];
                        }
                    } else {
                        foreach ($value as $k => $v) {
                            if ($k !== 'other_text') {
                                $selectedItems[] = $v;
                            }
                        }
                    }
                } else {
                    $selectedItems = $question->type === Question::TYPE_CHECKBOXES ? (array) $value : [$value];
                }

                $allowed = [];
                foreach ($question->options as $option) {
                    $allowed[] = (int) $option->id;
                }

                $allowsOther = method_exists($question, 'allowsOther') ? $question->allowsOther() : false;

                foreach ($selectedItems as $item) {
                    if ((string) $item === '__other__') {
                        if ($allowsOther && $otherText !== '') {
                            $answer = new Answer();
                            $answer->response_id = $response->id;
                            $answer->question_id = $question->id;
                            $answer->answer_text = mb_substr($otherText, 0, 2000);
                            $answer->save(false);
                        }
                        continue;
                    }

                    $optionId = (int) $item;

                    if (!in_array($optionId, $allowed, true)) {
                        continue;
                    }

                    $answer = new Answer();
                    $answer->response_id = $response->id;
                    $answer->question_id = $question->id;
                    $answer->option_id = $optionId;
                    $answer->save(false);
                }
            }

            $transaction->commit();
        } catch (\Exception $exception) {
            $transaction->rollBack();
            throw $exception;
        }

        $this->view->saved();
        return $this->redirect($this->contentContainer->createUrl('/survey/survey/results', ['id' => $survey->id]));
    }

    protected function isQuestionAnswered(Question $question, $value): bool
    {
        if ($question->isText() || $question->isLinearGrid()) {
            return trim((string) $value) !== '';
        }

        if ($question->type === Question::TYPE_MULTIPLE_CHOICE_GRID) {
            $rows = $question->getSettings()['rows'] ?? [];
            $gridInput = (array) $value;

            foreach ($rows as $rowLabel) {
                if (trim((string) ($gridInput[$rowLabel] ?? '')) === '') {
                    return false;
                }
            }

            return count($rows) > 0;
        }

        if ($question->type === Question::TYPE_CHECKBOX_GRID) {
            $rows = $question->getSettings()['rows'] ?? [];
            $gridInput = (array) $value;

            foreach ($rows as $rowLabel) {
                $cols = array_filter((array) ($gridInput[$rowLabel] ?? []), fn($v) => trim((string) $v) !== '');
                if (empty($cols)) {
                    return false;
                }
            }

            return count($rows) > 0;
        }

        $allowsOther = method_exists($question, 'allowsOther') ? $question->allowsOther() : false;

        if ($question->type === Question::TYPE_MULTIPLE_CHOICE) {
            if (is_array($value)) {
                $selected = $value['selected'] ?? null;
                $otherText = trim((string) ($value['other_text'] ?? ''));

                if ((string) $selected === '__other__') {
                    return $allowsOther && $otherText !== '';
                }

                return (int) $selected > 0;
            }

            if ((string) $value === '__other__') {
                return $allowsOther;
            }

            return (int) $value > 0;
        }

        if ($question->type === Question::TYPE_CHECKBOXES) {
            $otherText = '';
            $items = [];

            if (is_array($value)) {
                $otherText = trim((string) ($value['other_text'] ?? ''));
                foreach ($value as $k => $v) {
                    if ($k !== 'other_text') {
                        $items[] = $v;
                    }
                }
            } else {
                $items = (array) $value;
            }

            foreach ($items as $item) {
                if ((string) $item === '__other__') {
                    if ($allowsOther && $otherText !== '') {
                        return true;
                    }
                } elseif ((int) $item > 0) {
                    return true;
                }
            }

            return false;
        }

        return (int) $value > 0;
    }

    public function actionResults($id)
    {
        $survey = $this->findSurvey($id);
        $stats = [];

        foreach ($survey->questions as $question) {
            $row = [
                'question' => $question,
                'options' => [],
                'texts' => [],
                'other_answers' => [],
                'grid' => [],
                'total' => 0,
            ];

            if ($question->isText() || $question->isLinearGrid()) {
                $row['texts'] = Answer::find()
                    ->where(['question_id' => $question->id])
                    ->orderBy(['id' => SORT_ASC])
                    ->all();
                $row['total'] = count($row['texts']);
            } elseif ($question->isGrid()) {
                $settings = $question->getSettings();
                $rows = $settings['rows'] ?? [];
                $cols = $settings['columns'] ?? [];
                $answers = Answer::find()->where(['question_id' => $question->id])->all();
                $row['total'] = count($answers);

                foreach ($rows as $rLabel) {
                    $colCounts = [];
                    $rowTotal = 0;

                    foreach ($cols as $cLabel) {
                        $cnt = 0;
                        foreach ($answers as $ans) {
                            if ($ans->row_label === $rLabel && $ans->answer_text === $cLabel) {
                                $cnt++;
                            }
                        }
                        $colCounts[$cLabel] = $cnt;
                        $rowTotal += $cnt;
                    }

                    $row['grid'][] = [
                        'row' => $rLabel,
                        'columns' => $colCounts,
                        'total' => $rowTotal,
                    ];
                }
            } else {
                $allAnswers = Answer::find()->where(['question_id' => $question->id])->orderBy(['id' => SORT_ASC])->all();
                $row['total'] = count($allAnswers);

                foreach ($question->options as $option) {
                    $count = 0;
                    foreach ($allAnswers as $ans) {
                        if ((int) $ans->option_id === (int) $option->id) {
                            $count++;
                        }
                    }
                    $row['options'][] = [
                        'option' => $option,
                        'count' => $count,
                        'percent' => $row['total'] > 0 ? (int) round($count * 100 / $row['total']) : 0,
                    ];
                }

                $otherAnswers = [];
                foreach ($allAnswers as $ans) {
                    if (($ans->option_id === null || (int) $ans->option_id === 0) && trim((string) $ans->answer_text) !== '') {
                        $otherAnswers[] = $ans;
                    }
                }
                $row['other_answers'] = $otherAnswers;
                $otherCount = count($otherAnswers);

                $allowsOther = method_exists($question, 'allowsOther') ? $question->allowsOther() : false;
                if ($allowsOther || $otherCount > 0) {
                    $otherLabel = method_exists($question, 'getOtherLabel')
                        ? $question->getOtherLabel()
                        : Yii::t('SurveyModule.base', 'Other');

                    $row['other'] = [
                        'label' => $otherLabel,
                        'count' => $otherCount,
                        'percent' => $row['total'] > 0 ? (int) round($otherCount * 100 / $row['total']) : 0,
                        'answers' => $otherAnswers,
                    ];
                }
            }

            $stats[] = $row;
        }

        return $this->render('results', [
            'survey' => $survey,
            'stats' => $stats,
            'contentContainer' => $this->contentContainer,
        ]);
    }

    public function actionClose($id)
    {
        $this->forcePostRequest();
        $this->requireManage();
        $survey = $this->findSurvey($id);
        $survey->status = Survey::STATUS_CLOSED;
        $survey->save(false);
        $this->view->success(Yii::t('SurveyModule.base', 'Survey closed.'));

        return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]));
    }

    public function actionReopen($id)
    {
        $this->forcePostRequest();
        $this->requireManage();
        $survey = $this->findSurvey($id);
        $survey->status = Survey::STATUS_ACTIVE;
        $survey->save(false);
        $this->view->success(Yii::t('SurveyModule.base', 'Survey reopened.'));

        return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $survey->id]));
    }

    public function actionDelete($id)
    {
        $this->forcePostRequest();
        $this->requireManage();
        $survey = $this->findSurvey($id);
        $survey->delete();
        $this->view->success(Yii::t('SurveyModule.base', 'Survey deleted.'));

        return $this->redirect($this->contentContainer->createUrl('/survey/survey'));
    }

    public function actionCopy($id)
    {
        $this->forcePostRequest();
        $this->requireManage();

        $source = $this->findSurvey($id);
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $copy = new Survey();
            $copy->contentcontainer_id = $this->contentContainer->contentcontainer_id;
            $copy->title = mb_substr($source->title . ' ' . Yii::t('SurveyModule.base', '(Copy)'), 0, 255);
            $copy->description = $source->description;
            $copy->status = Survey::STATUS_ACTIVE;
            $copy->is_anonymous = (int) $source->is_anonymous;
            $copy->end_date = null;
            $copy->content->container = $this->contentContainer;
            $copy->content->visibility = $source->content->visibility ?? Content::VISIBILITY_PRIVATE;

            if (!$copy->save()) {
                $transaction->rollBack();
                $this->view->error(Yii::t('SurveyModule.base', 'Could not copy survey.'));
                return $this->redirect($this->contentContainer->createUrl('/survey/survey/view', ['id' => $source->id]));
            }

            foreach ($source->questions as $question) {
                $newQuestion = new Question();
                $newQuestion->survey_id = $copy->id;
                $newQuestion->question = $question->question;
                $newQuestion->type = $question->type;
                $newQuestion->is_required = (int) $question->is_required;
                $newQuestion->sort_order = (int) $question->sort_order;
                $newQuestion->setSettings($question->getSettings());
                $newQuestion->save(false);

                foreach ($question->options as $option) {
                    $newOption = new Option();
                    $newOption->question_id = $newQuestion->id;
                    $newOption->option_text = $option->option_text;
                    $newOption->sort_order = (int) $option->sort_order;
                    $newOption->save(false);
                }
            }

            $transaction->commit();
        } catch (\Exception $exception) {
            $transaction->rollBack();
            throw $exception;
        }

        $this->view->saved();
        return $this->redirect($this->contentContainer->createUrl('/survey/survey/edit', ['id' => $copy->id]));
    }

    public function actionExport($id)
    {
        $this->requireManage();

        $survey = $this->findSurvey($id);
        $questions = $survey->questions;

        $header = [Yii::t('SurveyModule.base', 'Response'), Yii::t('SurveyModule.base', 'Date')];

        if (!$survey->is_anonymous) {
            $header[] = Yii::t('SurveyModule.base', 'Member');
        }

        foreach ($questions as $question) {
            $header[] = $question->question;
        }

        $rows = [$header];

        foreach ($survey->responses as $response) {
            $rawCreated = $response->created_at;
			if (empty($rawCreated) || (is_numeric($rawCreated) && (int) $rawCreated <= 0)) {
				$formattedDate = '';
			} elseif (is_numeric($rawCreated)) {
				$formattedDate = date('Y-m-d H:i', (int) $rawCreated);
			} else {
				$ts = strtotime((string) $rawCreated);
				$formattedDate = $ts !== false ? date('Y-m-d H:i', $ts) : (string) $rawCreated;
			}

            $row = [$response->id, $formattedDate];

            if (!$survey->is_anonymous) {
                $row[] = $response->user !== null ? $response->user->displayName : '';
            }

            foreach ($questions as $question) {
                $values = [];

                foreach ($response->answers as $answer) {
                    if ((int) $answer->question_id === (int) $question->id) {
                        $label = $answer->getDisplayValue();
                        if ($answer->row_label) {
                            $label = $answer->row_label . ': ' . $label;
                        }
                        $values[] = $label;
                    }
                }

                $row[] = implode(' | ', $values);
            }

            $rows[] = $row;
        }

        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return Yii::$app->response->sendContentAsFile(
            $csv,
            'survey-' . $survey->id . '.csv',
            ['mimeType' => 'text/csv']
        );
    }

    protected function findSurvey($id): Survey
    {
        $survey = Survey::find()
            ->where([
                'id' => (int) $id,
                'contentcontainer_id' => $this->contentContainer->contentcontainer_id,
            ])
            ->one();

        if ($survey === null) {
            throw new NotFoundHttpException(Yii::t('SurveyModule.base', 'Survey not found.'));
        }

        return $survey;
    }

    /**
     * Creates or updates the survey with its questions and options.
     */
    protected function saveSurvey(SurveyForm $form, Survey $survey = null)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            if ($survey === null) {
                $survey = new Survey();
                $survey->contentcontainer_id = $this->contentContainer->contentcontainer_id;
                $survey->status = Survey::STATUS_ACTIVE;
                $survey->content->container = $this->contentContainer;
                $survey->content->visibility = Content::VISIBILITY_PRIVATE;
            }

            $survey->title = $form->title;
            $survey->description = $form->description;
            $survey->is_anonymous = (int) $form->is_anonymous;
            $survey->end_date = !empty($form->end_date) ? $form->end_date : null;

            if (!$survey->save()) {
                foreach ($survey->getFirstErrors() as $error) {
                    $form->addError('title', $error);
                }

                $transaction->rollBack();
                return null;
            }

            foreach ($survey->questions as $existing) {
                $existing->delete();
            }

            $questionOrder = 0;

            foreach ((array) $form->questions as $row) {
                $text = trim((string) ($row['question'] ?? ''));

                if ($text === '') {
                    continue;
                }

                $type = $row['type'] ?? Question::TYPE_MULTIPLE_CHOICE;

                $question = new Question();
                $question->survey_id = $survey->id;
                $question->question = mb_substr($text, 0, 500);
                $question->type = $type;
                $question->is_required = !empty($row['is_required']) ? 1 : 0;
                $question->sort_order = $questionOrder++;

                if (in_array($type, [Question::TYPE_MULTIPLE_CHOICE_GRID, Question::TYPE_CHECKBOX_GRID], true)) {
                    $question->setSettings([
                        'rows' => $form->parseOptions($row['grid_rows'] ?? ($row['rows'] ?? '')),
                        'columns' => $form->parseOptions($row['grid_columns'] ?? ($row['columns'] ?? ($row['options'] ?? ''))),
                    ]);
                } elseif ($type === Question::TYPE_LINEAR_GRID) {
                    $question->setSettings([
                        'min' => (int) ($row['scale_min'] ?? 1),
                        'max' => (int) ($row['scale_max'] ?? 5),
                        'min_label' => trim((string) ($row['scale_min_label'] ?? '')),
                        'max_label' => trim((string) ($row['scale_max_label'] ?? '')),
                    ]);
                } elseif (in_array($type, [Question::TYPE_MULTIPLE_CHOICE, Question::TYPE_CHECKBOXES], true)) {
                    $question->setSettings([
                        'allow_other' => !empty($row['allow_other']) ? 1 : 0,
                        'other_label' => trim((string) ($row['other_label'] ?? '')),
                    ]);
                }

                $question->save(false);

                if (!in_array($type, [
                    Question::TYPE_MULTIPLE_CHOICE,
                    Question::TYPE_CHECKBOXES,
                    Question::TYPE_DROPDOWN,
                ], true)) {
                    continue;
                }

                $optionOrder = 0;

                foreach ($form->parseOptions($row['options'] ?? '') as $optionText) {
                    $option = new Option();
                    $option->question_id = $question->id;
                    $option->option_text = $optionText;
                    $option->sort_order = $optionOrder++;
                    $option->save(false);
                }
            }

            $transaction->commit();

            return $survey;
        } catch (\Exception $exception) {
            $transaction->rollBack();
            throw $exception;
        }
    }

    /**
     * Turns the stored questions into rows for the question builder.
     */
    protected function formRows(Survey $survey): array
    {
        $rows = [];

        foreach ($survey->questions as $question) {
            $options = [];

            foreach ($question->options as $option) {
                $options[] = $option->option_text;
            }

            $settings = $question->getSettings();

            $rows[] = [
                'question' => $question->question,
                'type' => $question->type,
                'is_required' => (int) $question->is_required,
                'options' => implode("\n", $options),
                'allow_other' => !empty($settings['allow_other']) ? 1 : 0,
                'other_label' => $settings['other_label'] ?? '',
                'grid_rows' => implode("\n", $settings['rows'] ?? []),
                'grid_columns' => implode("\n", $settings['columns'] ?? []),
                'scale_min' => $settings['min'] ?? 1,
                'scale_max' => $settings['max'] ?? 5,
                'scale_min_label' => $settings['min_label'] ?? '',
                'scale_max_label' => $settings['max_label'] ?? '',
            ];
        }

        return $rows;
    }
}
