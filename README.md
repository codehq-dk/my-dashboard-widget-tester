# my-dashboard-widget-tester
Mydashboard widget tester for development of new widgets

![Screenshot](screenshot.png)

# Purpose
When developing new MyDashboard widgets you can use this packages to test settings and redering of your widget

# Installation
```bash
composer require-dev codehq-dk/my-dashboard-widget-tester 
```

# Setup

Create an public/index.php file with the following content. Replace <your-widget-name> with your widget type name e.g. BlackboardWidget

```php
<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use CodeHqDk\MyDashboard\Widget\<your-widget-name>\<your-widget-name>Provider;
use CodeHqDk\MyDashboard\WidgetTester\ProjectPaths;
use CodeHqDk\MyDashboard\WidgetTester\WidgetTester;

$project_path = new ProjectPaths(dirname(__DIR__));
$widget_tester = new WidgetTester(<your-widget-name>Provider::class, $project_path);
$widget_tester->start();

```