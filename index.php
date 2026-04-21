<?php

require_once 'config.php';
require_once 'Database.php';

$dsn = "mysql:host={$config['db']['host']};dbname={$config['db']['database']};charset=utf8";
$db = new Database($dsn, $config['db']['username'], $config['db']['password']);