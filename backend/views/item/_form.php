<?php

use common\models\Item;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\ActiveForm;
use common\models\ServerUser;
use yii\helpers\Url;
use kartik\depdrop\DepDrop;

/* @var $this yii\web\View */
/* @var $model common\models\Item */
/* @var $form yii\widgets\ActiveForm */
/* @var $authors yii\db\ActiveRecord[] */
/* @var $server yii\db\ActiveRecord[] */
/* @var $serverUsers yii\db\ActiveRecord[] */
/* @var $template yii\db\ActiveRecord[] */
/* @var $summa yii\db\ActiveRecord[] */

$monitoringPresets = [
    'off' => ['enabled' => false, 'interval' => '1440', 'strategy' => Item::NOTIFY_DISABLED],
    'critical' => ['enabled' => true, 'interval' => '15', 'strategy' => Item::NOTIFY_IMMEDIATE],
    'daily' => ['enabled' => true, 'interval' => '1440', 'strategy' => Item::NOTIFY_SUMMARY],
];
$checkIntervals = [
    5 => '5 минут',
    15 => '15 минут',
    60 => '1 час',
    360 => '6 часов',
    720 => '12 часов',
    1440 => '1 день',
];
$checkInterval = $model->check_interval;
$savedInterval = filter_var($checkInterval, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($savedInterval !== false && !isset($checkIntervals[$savedInterval])) {
    $checkIntervals[$savedInterval] = "{$savedInterval} мин.";
    ksort($checkIntervals);
}
$monitoringMode = 'advanced';
if (!$model->hasErrors('check_enabled') && !$model->hasErrors('check_interval') && !$model->hasErrors('notify_strategy')) {
    if (!$model->check_enabled) {
        $monitoringMode = 'off';
    } else {
        foreach ($monitoringPresets as $mode => $preset) {
            if ($preset['enabled'] && $preset['interval'] === (string)$checkInterval && $preset['strategy'] === $model->notify_strategy) {
                $monitoringMode = $mode;
                break;
            }
        }
    }
}

$this->registerJs('{
const itemMonitoringPresets = ' . Json::htmlEncode($monitoringPresets) . ';' . <<<'JS'

const mode = document.getElementById('item-monitoring-mode');
const advanced = document.getElementById('item-monitoring-advanced');
const enabled = document.getElementById('item-check_enabled');
const interval = document.getElementById('item-check_interval');
const strategy = document.getElementById('item-notify_strategy');

mode.addEventListener('change', () => {
    const preset = itemMonitoringPresets[mode.value];
    advanced.hidden = Boolean(preset);
    if (preset) {
        enabled.checked = preset.enabled;
        interval.value = preset.interval;
        strategy.value = preset.strategy;
    }
});

advanced.hidden = mode.value !== 'advanced';
mode.parentElement.hidden = false;
}
JS);
?>

<div class="item-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="box">
        <div class="row">
            <div class="col-xs-2">
                <?= $form->field($model, 'protocol')->dropDownList([
                'https' => 'https',
                'http' => 'http',
]) ?>
            </div>
            <div class="col-xs-4">
                <?= $form->field($model, 'domain')->textInput(['maxlength' => 255]) ?>
            </div>
            <div class="col-xs-4">
                <?= $form->field($model, 'alias')->textInput(['maxlength' => 255]) ?>
            </div>
            <div class="col-xs-2">
                <?= $form->field($model, 'parent_id')->textInput(['maxlength' => 11]) ?>
            </div>
        </div>

        <?= $form->field($model, 'admin_link')->textInput(['maxlength' => 512]) ?>

        <div class="admin_link-autocomplit">
            <a href="#" data-id="/sitemanage"
               class="admin_link-autocomplit__link admin_link-autocomplit--js">/sitemanage</a>
            <a href="#" data-id="/wp-admin"
               class="admin_link-autocomplit__link admin_link-autocomplit--js">/wp-admin</a>
            <a href="#" data-id="/user/login"
               class="admin_link-autocomplit__link admin_link-autocomplit--js">/user/login</a>
        </div>
    </div>

    <div class="box">
        <div class="row">
            <div class="col-sm-6">
                <?= $form->field($model, 'server_id')->dropDownList(
                    ArrayHelper::map(
                        $server,
                        'id',
                        function ($server) {
                            return $server['ip'] . ' - ' . $server['title'];
                        }
                    ),
                    ['id' => 'server-id']
                ); ?>
                <?= Html::hiddenInput('input-server-user-id', $model->server_user_id, ['id' => 'input-server-user-id']); ?>
            </div>
            <div class="col-sm-6">
                <?php
                if (!empty($serverUsers)) {
                    foreach ($serverUsers as $serverUser) {
                        $data[$serverUser['id']] = $serverUser['title'];
                    }
                    echo $form->field($model, 'server_user_id')->widget(DepDrop::classname(), [
                        'type' => DepDrop::TYPE_SELECT2,
                        'options' => ['id' => 'server-user-id'],
                        'data' => $data,
                        'pluginOptions' => [
                            'depends' => ['server-id'],
                            'placeholder' => 'Select...',
                            'url' => Url::to(['/item/server-user']),
                            'params' => ['input-server-user-id'],
                        ],
                    ]);
                } else {
                    echo $form->field($model, 'server_user_id')->widget(DepDrop::classname(), [
                        'options' => ['id' => 'server-user-id'],
                        'pluginOptions' => [
                            'depends' => ['server-id'],
                            'placeholder' => 'Select...',
                            'url' => Url::to(['/item/server-user']),
                            'params' => ['input-server-user-id'],
                        ],
                    ]);
                }
                ?>
            </div>
        </div>
    </div>

    <div class="box">
        <?= $form->field($model, 'template_id')->dropDownList(
            ArrayHelper::map($template, 'id', 'title')
        ) ?>

        <?= $form->field($model, 'content')->textarea(['rows' => 6]) ?>

        <div class="form-group" hidden>
            <?= Html::label('Мониторинг сайта', 'item-monitoring-mode') ?>
            <?= Html::dropDownList('monitoring-mode', $monitoringMode, [
                'off' => 'Выключено',
                'critical' => 'Критические сайты — каждые 15 минут, Telegram',
                'daily' => 'Ежедневный отчёт — одна проверка в день',
                'advanced' => 'Расширенные настройки',
            ], ['id' => 'item-monitoring-mode', 'class' => 'form-control', 'aria-controls' => 'item-monitoring-advanced']) ?>
        </div>
        <div id="item-monitoring-advanced">
            <div class="row">
                <div class="col-xs-4">
                    <?= $form->field($model, 'check_interval')->dropDownList($checkIntervals, [
                        'value' => $checkInterval === null || $checkInterval === '' ? 1440 : $checkInterval,
                    ])->label('Интервал проверки') ?>
                </div>
                <div class="col-xs-4">
                    <?= $form->field($model, 'notify_strategy')->dropDownList([
                        Item::NOTIFY_IMMEDIATE => 'Мгновенно (в Telegram)',
                        Item::NOTIFY_SUMMARY => 'Ежедневный отчёт',
                        Item::NOTIFY_DISABLED => 'Отключено',
                    ], ['value' => $model->notify_strategy ?: Item::NOTIFY_DISABLED])->label('Уведомления') ?>
                </div>
                <div class="col-xs-4">
                    <?= $form->field($model, 'check_enabled')->checkbox()->label('Включить проверки') ?>
                </div>
            </div>
        </div>
        <p class="help-block">Для демо-сайтов настройки применятся после публикации.</p>

        <div class="row">
            <div class="col-sm-4">
                <?= $form->field($model, 'publish_date')->textInput() ?>
            </div>
            <div class="col-sm-4">
                <?= $form->field($model, 'publish_status')->dropDownList(
                    [
                        Item::STATUS_PUBLISH => Yii::t('backend', 'Published'),
                        Item::STATUS_DRAFT => Yii::t('backend', 'Draft'),
                        Item::STATUS_DEMO => 'Демо',
                    ]
                ) ?>
            </div>
            <div class="col-sm-4">
                <?= $form->field($model, 'author_id')->dropDownList(
                    ArrayHelper::map($authors, 'id', 'title')
                ) ?>
            </div>
        </div>

    </div>

    <div class="form-group">
        <?php echo Html::submitButton(
            $model->isNewRecord
                ? Yii::t('backend', 'Create')
                : Yii::t('backend', 'Update'),
            [
                'class' => $model->isNewRecord
                    ? 'btn btn-success'
                    : 'btn btn-primary'
            ],
        ); ?>
    </div>
    <?php ActiveForm::end(); ?>

</div>
