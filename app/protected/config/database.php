<?php

// This is the database connection configuration.
// Environment variables will be set during Azure deployment
$mysqlHost = getenv('MYSQL_HOST') ?: 'localhost';
$mysqlDb = getenv('MYSQL_DATABASE') ?: 'yii_app';
$mysqlUser = getenv('MYSQL_USER') ?: 'root';
$mysqlPass = getenv('MYSQL_PASSWORD') ?: '';

return array(
	'connectionString' => "mysql:host={$mysqlHost};dbname={$mysqlDb}",
	'emulatePrepare' => true,
	'username' => $mysqlUser,
	'password' => $mysqlPass,
	'charset' => 'utf8mb4',
	'enableProfiling' => YII_DEBUG,
	'enableParamLogging' => YII_DEBUG,
	'schemaCachingDuration' => 3600,
	'initSQLs' => array(
		"SET time_zone = '+00:00'",
	),
);