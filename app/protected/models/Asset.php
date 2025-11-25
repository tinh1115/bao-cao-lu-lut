<?php

class Asset extends CActiveRecord
{
    public static function model($className=__CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'assets';
    }

    public function rules()
    {
        return array(
            array('user_id', 'required'),
            array('user_id, report_id, size', 'numerical', 'integerOnly'=>true),
            array('filename', 'length', 'max'=>255),
            array('blob_path', 'length', 'max'=>500),
            array('mime', 'length', 'max'=>100),
        );
    }

    public function relations()
    {
        return array(
            'user' => array(self::BELONGS_TO, 'User', 'user_id'),
            'report' => array(self::BELONGS_TO, 'Report', 'report_id'),
        );
    }

    public function attributeLabels()
    {
        return array(
            'id' => 'ID',
            'user_id' => 'Uploaded By',
            'report_id' => 'Report',
            'filename' => 'Filename',
            'blob_path' => 'Storage Path',
            'mime' => 'MIME Type',
            'size' => 'Size (bytes)',
            'created_at' => 'Uploaded At',
        );
    }

    /**
     * Upload file to Azure Blob Storage
     * @param CUploadedFile $file
     * @param integer $userId
     * @param integer $reportId
     * @return Asset|false
     */
    public static function uploadFile($file, $userId, $reportId = null)
    {
        if (!$file) {
            return false;
        }

        // Validate file
        $allowedMimes = array('image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'video/mp4');
        $maxSize = 10 * 1024 * 1024; // 10MB

        if (!in_array($file->type, $allowedMimes)) {
            Yii::log('Invalid file type: ' . $file->type, CLogger::LEVEL_ERROR);
            return false;
        }

        if ($file->size > $maxSize) {
            Yii::log('File too large: ' . $file->size, CLogger::LEVEL_ERROR);
            return false;
        }

        // Generate unique filename
        $extension = pathinfo($file->name, PATHINFO_EXTENSION);
        $uniqueName = uniqid() . '_' . time() . '.' . $extension;
        $container = 'floodcare-uploads';
        
        // Upload to blob
        try {
            $blobPath = AzureBlobHelper::uploadFile($file->tempName, $container, $uniqueName);
            
            if (!$blobPath) {
                Yii::log('Failed to upload to blob storage', CLogger::LEVEL_ERROR);
                return false;
            }

            // Create asset record
            $asset = new Asset();
            $asset->user_id = $userId;
            $asset->report_id = $reportId;
            $asset->filename = $file->name;
            $asset->blob_path = $blobPath;
            $asset->mime = $file->type;
            $asset->size = $file->size;

            if ($asset->save()) {
                return $asset;
            } else {
                Yii::log('Failed to save asset: ' . print_r($asset->errors, true), CLogger::LEVEL_ERROR);
                return false;
            }
        } catch (Exception $e) {
            Yii::log('Exception uploading file: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
            return false;
        }
    }

    /**
     * Get public URL for asset (with SAS token)
     * @param integer $expiryHours
     * @return string
     */
    public function getPublicUrl($expiryHours = 24)
    {
        return AzureBlobHelper::getPublicUrl($this->blob_path, $expiryHours);
    }

    /**
     * Delete asset and remove from blob storage
     * @return boolean
     */
    public function deleteWithBlob()
    {
        $deleted = AzureBlobHelper::deleteFile($this->blob_path);
        if ($deleted) {
            return $this->delete();
        }
        return false;
    }

    /**
     * Get human-readable file size
     * @return string
     */
    public function getFormattedSize()
    {
        $bytes = $this->size;
        $units = array('B', 'KB', 'MB', 'GB');
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Check if asset is an image
     * @return boolean
     */
    public function isImage()
    {
        return strpos($this->mime, 'image/') === 0;
    }
}
