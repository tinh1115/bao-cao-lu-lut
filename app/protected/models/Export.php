<?php

class Export extends CActiveRecord
{
    public static function model($className=__CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'exports';
    }

    public function rules()
    {
        return array(
            array('report_id', 'required'),
            array('report_id, user_id', 'numerical', 'integerOnly'=>true),
            array('type', 'in', 'range'=>array('pdf', 'summary')),
            array('status', 'in', 'range'=>array('queued', 'processing', 'ready', 'error')),
            array('blob_path', 'length', 'max'=>500),
            array('error_message', 'safe'),
        );
    }

    public function relations()
    {
        return array(
            'report' => array(self::BELONGS_TO, 'Report', 'report_id'),
            'user' => array(self::BELONGS_TO, 'User', 'user_id'),
        );
    }

    public function attributeLabels()
    {
        return array(
            'id' => 'ID',
            'report_id' => 'Report',
            'user_id' => 'Requested By',
            'type' => 'Export Type',
            'blob_path' => 'File Path',
            'status' => 'Status',
            'error_message' => 'Error Message',
            'created_at' => 'Created At',
            'completed_at' => 'Completed At',
        );
    }

    /**
     * Queue export for processing
     * @param integer $reportId
     * @param integer $userId
     * @param string $type
     * @return Export|false
     */
    public static function queueExport($reportId, $userId = null, $type = 'pdf')
    {
        $export = new Export();
        $export->report_id = $reportId;
        $export->requested_by = $userId;
        $export->format = $type;
        $export->status = 'queued';

        if ($export->save()) {
            // Push to Redis queue
            $redis = Yii::app()->cache;
            if ($redis instanceof CRedisCache) {
                $payload = CJSON::encode(array(
                    'export_id' => $export->id,
                    'report_id' => $reportId,
                    'type' => $type,
                ));
                
                $redis->executeCommand('RPUSH', array('exports:queue', $payload));
                Yii::log('Export queued: ' . $export->id, CLogger::LEVEL_INFO);
            }
            
            return $export;
        }

        return false;
    }

    /**
     * Mark export as processing
     * @return boolean
     */
    public function markProcessing()
    {
        $this->status = 'processing';
        return $this->save(false);
    }

    /**
     * Mark export as ready
     * @param string $blobPath
     * @return boolean
     */
    public function markReady($blobPath)
    {
        $this->status = 'ready';
        $this->blob_path = $blobPath;
        $this->completed_at = new CDbExpression('NOW()');
        return $this->save(false);
    }

    /**
     * Mark export as error
     * @param string $errorMessage
     * @return boolean
     */
    public function markError($errorMessage)
    {
        $this->status = 'error';
        $this->error_message = $errorMessage;
        $this->completed_at = new CDbExpression('NOW()');
        return $this->save(false);
    }

    /**
     * Get public URL for export file
     * @param integer $expiryHours
     * @return string|null
     */
    public function getPublicUrl($expiryHours = 24)
    {
        if ($this->status === 'ready' && $this->blob_path) {
            return AzureBlobHelper::getPublicUrl($this->blob_path, $expiryHours);
        }
        return null;
    }
}
