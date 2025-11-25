<?php

// uncomment the following to define a path alias
// Yii::setPathOfAlias('local','path/to/local-folder');

// This is the main Web application configuration. Any writable
// CWebApplication properties can be configured here.
return array(
	'basePath'=>dirname(__FILE__).DIRECTORY_SEPARATOR.'..',
	'name'=>'Báo Cáo Lũ Lụt',
	'language'=>'vi',
	'sourceLanguage'=>'en',

	// preloading 'log' component
	'preload'=>array('log'),

	// autoloading model and component classes
	'import'=>array(
		'application.models.*',
		'application.components.*',
	),

	'modules'=>array(
		// uncomment the following to enable the Gii tool
		/*
		'gii'=>array(
			'class'=>'system.gii.GiiModule',
			'password'=>'Enter Your Password Here',
			// If removed, Gii defaults to localhost only. Edit carefully to taste.
			'ipFilters'=>array('127.0.0.1','::1'),
		),
		*/
	),

	// application components
	'components'=>array(

		'user'=>array(
			// enable cookie-based authentication
			'allowAutoLogin'=>true,
		),

		// URL Manager with clean URLs
		'urlManager'=>array(
			'urlFormat'=>'path',
			'showScriptName'=>false,
			'rules'=>array(
				'<controller:\w+>/<id:\d+>'=>'<controller>/view',
				'<controller:\w+>/<action:\w+>/<id:\d+>'=>'<controller>/<action>',
				'<controller:\w+>/<action:\w+>'=>'<controller>/<action>',
			),
		),

		// Redis Cache configuration
		'cache'=>array(
			'class'=>'CRedisCache',
			'hostname'=>getenv('REDIS_HOST') ?: '127.0.0.1',
			'port'=>getenv('REDIS_PORT') ?: 6379,
			'password'=>getenv('REDIS_PASSWORD') ?: null,
			'database'=>0,
		),

		// database settings are configured in database.php
		'db'=>require(dirname(__FILE__).'/database.php'),

		// Azure Blob Storage component
		'blobStorage'=>array(
			'class'=>'application.components.AzureBlobStorage',
			'accountName'=>getenv('AZURE_STORAGE_ACCOUNT') ?: '',
			'accountKey'=>getenv('AZURE_STORAGE_KEY') ?: '',
			'containerName'=>getenv('AZURE_STORAGE_CONTAINER') ?: 'yii-app',
		),

		'errorHandler'=>array(
			// use 'site/error' action to display errors
			'errorAction'=>YII_DEBUG ? null : 'site/error',
		),

		'log'=>array(
			'class'=>'CLogRouter',
			'routes'=>array(
				array(
					'class'=>'CFileLogRoute',
					'levels'=>'error, warning',
				),
				// uncomment the following to show log messages on web pages
				/*
				array(
					'class'=>'CWebLogRoute',
				),
				*/
			),
		),

	),

	// application-level parameters that can be accessed
	// using Yii::app()->params['paramName']
	'params'=>array(
		// this is used in contact page
		'adminEmail'=>getenv('ADMIN_EMAIL') ?: 'webmaster@example.com',
	),
);
