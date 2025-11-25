<?php

/**
 * UserIdentity represents the data needed to identity a user.
 * It contains the authentication method that checks if the provided
 * data can identity the user.
 */
class UserIdentity extends CUserIdentity
{
	private $_id;

	public function authenticate()
	{
		Yii::log("[AUTH] Attempting to authenticate user: {$this->username}", 'info', 'application.auth');
		
		$user = User::findByUsername($this->username);
		
		if ($user === null) {
			Yii::log("[AUTH] User not found: {$this->username}", 'warning', 'application.auth');
			$this->errorCode = self::ERROR_USERNAME_INVALID;
		} elseif (!$user->validatePassword($this->password)) {
			Yii::log("[AUTH] Invalid password for user: {$this->username}", 'warning', 'application.auth');
			Yii::log("[AUTH] Password hash in DB: {$user->password_hash}", 'info', 'application.auth');
			$this->errorCode = self::ERROR_PASSWORD_INVALID;
		} else {
			Yii::log("[AUTH] Authentication successful for user: {$this->username}", 'info', 'application.auth');
			$this->_id = $user->id;
			$this->setState('role', $user->role);
			$this->setState('email', $user->email);
			$this->errorCode = self::ERROR_NONE;
		}
		
		return !$this->errorCode;
	}

	public function getId()
	{
		return $this->_id;
	}
}