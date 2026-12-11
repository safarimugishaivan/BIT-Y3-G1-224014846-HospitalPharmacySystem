<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/controllers/ApiController.php';

$endpoint = $_GET['endpoint'] ?? '';
(new ApiController())->handle($endpoint);