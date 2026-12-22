<?php

namespace CodeHqDk\MyDashboard\WidgetTester\StartPage;

use CodeHqDk\MyDashboard\WidgetTester\ShowSettingsForm\ShowSettingsFormProvider;
use CodeHqDk\MyDashboard\WidgetTester\ShowTestWidget\ShowTestWidgetProvider;

/**
 * @var StartPageView $view
 */
?>
<!DOCTYPE html>
<html lang="da" class="pico">
    <head>
        <title>MyDashboard Widget tester</title></head>
    <body>
        <h1>MyDashboard widget tester</h1>
        <hr>
        <img    src="/assets/widgets/<?= $view->getWidgetType()::getTypeId() ?>/icon/<?= $view->getWidgetType()->getIcon() ?>"
                alt="Widget type ikon"
                width="500"
                height="500">
        <p>Widget type id: <strong><?= $view->getWidgetType()::getTypeId() ?></strong></p>
        <p>Widget name: <strong><?= $view->getWidgetType()->getName() ?></strong></p>
        <p>Widget Description: <strong><?= $view->getWidgetType()->getDescription() ?></strong></p>

        <h2>Show widget</h2>
        <a href="<?= ShowTestWidgetProvider::SHOW_TEST_WIDGET ?>">Click here</a>
        <h2>Edit widget settings</h2>
        <a href="<?= ShowSettingsFormProvider::SHOW_TEST_WIDGET_FORM ?>">Click here</a>
        <hr>
        <h1>Promotion html</h1>
        <?= $view->getWidgetType()->getPromotionHtml() ?>
    </body>
</html>


