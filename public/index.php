<?php

declare(strict_types=1);

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../models/SubscriptionModel.php';
require __DIR__ . '/../controllers/SubscriptionController.php';

$pdo = getDbConnection();
$model = new SubscriptionModel($pdo);
$controller = new SubscriptionController($model);
$controller->handleRequest();