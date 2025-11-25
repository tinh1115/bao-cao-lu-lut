<?php

class User extends CActiveRecord
{
    public static function model($className=__CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'users';
    }

    public function rules()
    {
        return array(
            array('username, email, password_hash', 'required'),
            array('username, email', 'unique'),
            array('username', 'length', 'max'=>100),
            array('email', 'email'),
            array('email', 'length', 'max'=>255),
            array('role', 'in', 'range'=>array('user', 'inspector', 'admin')),
        );
    }

    public function relations()
    {
        return array(
            'reports' => array(self::HAS_MANY, 'Report', 'user_id'),
            'assets' => array(self::HAS_MANY, 'Asset', 'user_id'),
        );
    }

    public function attributeLabels()
    {
        return array(
            'id' => 'ID',
            'username' => 'Username',
            'email' => 'Email',
            'role' => 'Role',
            'created_at' => 'Created At',
        );
    }

    /**
     * Get display name (alias for username)
     * @return string
     */
    public function getName()
    {
        return $this->username;
    }

    /**
     * Validates password
     * @param string $password
     * @return boolean
     */
    public function validatePassword($password)
    {
        Yii::log("[AUTH] Validating password for user: {$this->username}", 'info', 'application.auth');
        Yii::log("[AUTH] Password hash: {$this->password_hash}", 'info', 'application.auth');
        Yii::log("[AUTH] Password provided: {$password}", 'info', 'application.auth');
        
        $result = password_verify($password, $this->password_hash);
        
        Yii::log("[AUTH] Password verification result: " . ($result ? 'PASS' : 'FAIL'), 'info', 'application.auth');
        
        return $result;
    }

    /**
     * Sets password hash from plain text password
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password_hash = password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Check if user has specific role
     * @param string $role
     * @return boolean
     */
    public function hasRole($role)
    {
        if (is_array($role)) {
            return in_array($this->role, $role);
        }
        return $this->role === $role;
    }

    /**
     * Check if user can edit report
     * @param Report $report
     * @return boolean
     */
    public function canEditReport($report)
    {
        return $this->id == $report->user_id || $this->hasRole(array('inspector', 'admin'));
    }

    /**
     * Find user by username
     * @param string $username
     * @return User|null
     */
    public static function findByUsername($username)
    {
        return self::model()->findByAttributes(array('username'=>$username));
    }
}
