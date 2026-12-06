<?php
/**
 * Weighing transfer endpoint: php/modules/Weight/
 *
 * Send an "action" (see WeightController for the list).
 */
session_start(); // must run before permissions.php is loaded
require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/../../controllers/WeightController.php';

$controller = new WeightController($db);
$controller->handleRequest();
