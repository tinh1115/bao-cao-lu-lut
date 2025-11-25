<?php

// This is the configuration for yiic console application.
// Any writable CConsoleApplication properties can be configured here.
return array(
	'basePath'=>dirname(__FILE__).DIRECTORY_SEPARATOR.'..',
	'name'=>'My Console Application',

	// preloading 'log' component
	'preload'=>array('log'),

	// application components
	'components'=>array(

		'cache'=>array(
			'class'=>'CRedisCache',
			'hostname'=>getenv('REDIS_HOST') ?: '127.0.0.1',
			'port'=>getenv('REDIS_PORT') ?: 6379,
			'password'=>getenv('REDIS_PASSWORD') ?: 'RedisLZxjIAE81wvnRM5e@2025',
			'database'=>0,
		),

		// database settings are configured in database.php
		'db'=>require(dirname(__FILE__).'/database.php'),

		'log'=>array(
			'class'=>'CLogRouter',
			'routes'=>array(
				array(
					'class'=>'CFileLogRoute',
					'levels'=>'error, warning',
				),
			),
		),

	),
);
