<?php

class SiteController extends Controller
{
	/**
	 * Declares class-based actions.
	 */
	public function actions()
	{
		return array(
			// captcha action renders the CAPTCHA image displayed on the contact page
			'captcha'=>array(
				'class'=>'CCaptchaAction',
				'backColor'=>0xFFFFFF,
			),
			// page action renders "static" pages stored under 'protected/views/site/pages'
			// They can be accessed via: index.php?r=site/page&view=FileName
			'page'=>array(
				'class'=>'CViewAction',
			),
		);
	}

	/**
	 * This is the default 'index' action that is invoked
	 * when an action is not explicitly requested by users.
	 */
	public function actionIndex()
	{
		// Get recent reports for dashboard
		$criteria = new CDbCriteria();
		$criteria->condition = 'is_public = 1';
		if (Yii::app()->user->id) {
			$criteria->condition .= ' OR user_id = :userId';
			$criteria->params = array(':userId' => Yii::app()->user->id);
		}
		$criteria->order = 'created_at DESC';
		$criteria->limit = 10;
		
		$recentReports = Report::model()->findAll($criteria);
		
		// Get statistics
		$totalReports = Report::model()->count();
		$submittedCount = Report::model()->count('status = "submitted"');
		$verifiedCount = Report::model()->count('status = "verified"');
		
		// Category breakdown
		$categoryStats = array();
		foreach (Report::getCategoryOptions() as $key => $label) {
			$categoryStats[$label] = Report::model()->count('category = :cat', array(':cat' => $key));
		}
		
		// Test connections
		$status = array(
			'mysql' => $this->testMysql(),
			'redis' => $this->testRedis(),
			'blob' => $this->testBlobStorage(),
		);
		
		$this->render('index', array(
			'recentReports' => $recentReports,
			'totalReports' => $totalReports,
			'submittedCount' => $submittedCount,
			'verifiedCount' => $verifiedCount,
			'categoryStats' => $categoryStats,
			'status' => $status,
		));
	}
	
	/**
	 * Test MySQL connection
	 */
	private function testMysql()
	{
		try {
			Yii::app()->db->createCommand('SELECT 1')->queryScalar();
			return 'Đã kết nối';
		} catch (Exception $e) {
			return 'Lỗi: ' . $e->getMessage();
		}
	}
	
	/**
	 * Test Redis connection
	 */
	private function testRedis()
	{
		try {
			if (Yii::app()->cache instanceof CRedisCache) {
				Yii::app()->cache->set('test_key', 'test_value', 60);
				$value = Yii::app()->cache->get('test_key');
				return $value === 'test_value' ? 'Đã kết nối' : 'Thất bại';
			}
			return 'Chưa cấu hình';
		} catch (Exception $e) {
			return 'Lỗi: ' . $e->getMessage();
		}
	}
	
	/**
	 * Test Azure Blob Storage
	 */
	private function testBlobStorage()
	{
		try {
			$blob = Yii::app()->getComponent('blobStorage');
			if ($blob) {
				return 'Đã cấu hình';
			}
			return 'Chưa cấu hình';
		} catch (Exception $e) {
			return 'Lỗi: ' . $e->getMessage();
		}
	}

	/**
	 * This is the action to handle external exceptions.
	 */
	public function actionError()
	{
		if($error=Yii::app()->errorHandler->error)
		{
			if(Yii::app()->request->isAjaxRequest)
				echo $error['message'];
			else
				$this->render('error', $error);
		}
	}

	/**
	 * Displays the contact page
	 */
	public function actionContact()
	{
		$model=new ContactForm;
		if(isset($_POST['ContactForm']))
		{
			$model->attributes=$_POST['ContactForm'];
			if($model->validate())
			{
				$name='=?UTF-8?B?'.base64_encode($model->name).'?=';
				$subject='=?UTF-8?B?'.base64_encode($model->subject).'?=';
				$headers="From: $name <{$model->email}>\r\n".
					"Reply-To: {$model->email}\r\n".
					"MIME-Version: 1.0\r\n".
					"Content-Type: text/plain; charset=UTF-8";

				mail(Yii::app()->params['adminEmail'],$subject,$model->body,$headers);
				Yii::app()->user->setFlash('contact','Thank you for contacting us. We will respond to you as soon as possible.');
				$this->refresh();
			}
		}
		$this->render('contact',array('model'=>$model));
	}

	/**
	 * Displays the login page
	 */
	public function actionLogin()
	{
		$model=new LoginForm;

		// if it is ajax validation request
		if(isset($_POST['ajax']) && $_POST['ajax']==='login-form')
		{
			echo CActiveForm::validate($model);
			Yii::app()->end();
		}

		// collect user input data
		if(isset($_POST['LoginForm']))
		{
			$model->attributes=$_POST['LoginForm'];
			// validate user input and redirect to the previous page if valid
			if($model->validate() && $model->login())
				$this->redirect(Yii::app()->user->returnUrl);
		}
		// display the login form
		$this->render('login',array('model'=>$model));
	}

	/**
	 * Logs out the current user and redirect to homepage.
	 */
	public function actionLogout()
	{
		Yii::app()->user->logout();
		$this->redirect(Yii::app()->homeUrl);
	}
	
	/**
	 * Health check endpoint for monitoring
	 */
	public function actionHealth()
	{
		header('Content-Type: application/json');
		
		$health = array(
			'status' => 'ok',
			'timestamp' => date('c'),
			'checks' => array(
				'database' => $this->checkDatabase(),
				'redis' => $this->checkRedis(),
			),
		);
		
		// Determine overall status
		$allOk = true;
		foreach ($health['checks'] as $check) {
			if ($check['status'] !== 'ok') {
				$allOk = false;
				break;
			}
		}
		
		if (!$allOk) {
			header('HTTP/1.1 503 Service Unavailable');
			$health['status'] = 'error';
		}
		
		echo json_encode($health, JSON_PRETTY_PRINT);
		Yii::app()->end();
	}
	
	/**
	 * Check database connection
	 */
	private function checkDatabase()
	{
		try {
			$startTime = microtime(true);
			Yii::app()->db->createCommand('SELECT 1')->queryScalar();
			$duration = round((microtime(true) - $startTime) * 1000, 2);
			
			return array(
				'status' => 'ok',
				'response_time_ms' => $duration,
			);
		} catch (Exception $e) {
			return array(
				'status' => 'error',
				'error' => $e->getMessage(),
			);
		}
	}
	
	/**
	 * Check Redis connection
	 */
	private function checkRedis()
	{
		try {
			$startTime = microtime(true);
			Yii::app()->cache->set('health_check', time(), 60);
			Yii::app()->cache->get('health_check');
			$duration = round((microtime(true) - $startTime) * 1000, 2);
			
			return array(
				'status' => 'ok',
				'response_time_ms' => $duration,
			);
		} catch (Exception $e) {
			return array(
				'status' => 'error',
				'error' => $e->getMessage(),
			);
		}
	}
}