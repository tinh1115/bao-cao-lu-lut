<?php

class ReportVersion extends CActiveRecord
{
    public static function model($className=__CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'report_versions';
    }

    public function rules()
    {
        return array(
            array('report_id, author_id', 'required'),
            array('report_id, author_id', 'numerical', 'integerOnly'=>true),
            array('note', 'length', 'max'=>255),
            array('data_json', 'safe'),
        );
    }

    public function relations()
    {
        return array(
            'report' => array(self::BELONGS_TO, 'Report', 'report_id'),
            'author' => array(self::BELONGS_TO, 'User', 'author_id'),
        );
    }

    public function attributeLabels()
    {
        return array(
            'id' => 'ID',
            'report_id' => 'Report',
            'author_id' => 'Modified By',
            'data_json' => 'Version Data',
            'note' => 'Change Note',
            'created_at' => 'Created At',
        );
    }

    /**
     * Get version data as array
     * @return array
     */
    public function getData()
    {
        return $this->data_json ? CJSON::decode($this->data_json) : array();
    }
}
