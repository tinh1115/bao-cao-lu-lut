<?php

class Report extends CActiveRecord
{
    public $uploadedFiles;

    public static function model($className=__CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'reports';
    }

    public function rules()
    {
        return array(
            array('user_id, category, latitude, longitude', 'required'),
            array('title', 'length', 'max'=>255),
            array('description', 'safe'),
            array('category', 'in', 'range'=>array('residential', 'commercial', 'infrastructure', 'agriculture', 'other')),
            array('status', 'in', 'range'=>array('draft', 'submitted', 'in_review', 'verified', 'rejected', 'closed')),
            array('latitude, longitude', 'numerical'),
            array('address', 'length', 'max'=>255),
            array('data_json, is_public', 'safe'),
        );
    }

    public function relations()
    {
        return array(
            'user' => array(self::BELONGS_TO, 'User', 'user_id'),
            'submitter' => array(self::BELONGS_TO, 'User', 'user_id'),
            'assets' => array(self::HAS_MANY, 'Asset', 'report_id'),
            'versions' => array(self::HAS_MANY, 'ReportVersion', 'report_id', 'order'=>'versions.created_at DESC'),
            'exports' => array(self::HAS_MANY, 'Export', 'report_id'),
        );
    }

    public function attributeLabels()
    {
        return array(
            'id' => 'ID',
            'user_id' => 'Người báo cáo',
            'title' => 'Tiêu đề',
            'description' => 'Mô tả',
            'category' => 'Loại báo cáo',
            'latitude' => 'Vĩ độ',
            'longitude' => 'Kinh độ',
            'address' => 'Địa chỉ',
            'status' => 'Trạng thái',
            'data_json' => 'Dữ liệu bổ sung',
            'is_public' => 'Công khai',
            'created_at' => 'Ngày gửi',
            'updated_at' => 'Cập nhật lần cuối',
        );
    }

    /**
     * Get structured data as array
     * @return array
     */
    public function getData()
    {
        return $this->data_json ? CJSON::decode($this->data_json) : array();
    }

    /**
     * Set structured data from array
     * @param array $data
     */
    public function setData($data)
    {
        $this->data_json = CJSON::encode($data);
    }

    /**
     * Save version before update
     * @param string $note
     * @param integer $authorId
     * @return boolean
     */
    public function saveVersion($note = '', $authorId = null)
    {
        $version = new ReportVersion();
        $version->report_id = $this->id;
        $version->changed_by = $authorId ? $authorId : $this->user_id;
        $version->change_summary = $note;
        
        $versionData = array(
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'data' => $this->getData(),
        );
        $version->snapshot_data = CJSON::encode($versionData);
        
        return $version->save();
    }

    /**
     * Convert report to plain text for search/export
     * @return string
     */
    public function toPlainText()
    {
        $text = "Report #" . $this->id . "\n";
        $text .= "Title: " . $this->title . "\n";
        $text .= "Category: " . $this->category . "\n";
        $text .= "Status: " . $this->status . "\n";
        $text .= "Address: " . $this->address . "\n";
        if ($this->latitude && $this->longitude) {
            $text .= "Location: " . $this->latitude . ", " . $this->longitude . "\n";
        }
        $text .= "Submitted: " . $this->created_at . "\n";
        $text .= "Reporter: " . $this->user->username . "\n\n";
        $text .= "Description:\n" . $this->description . "\n\n";
        
        $data = $this->getData();
        if (!empty($data)) {
            $text .= "Additional Information:\n";
            foreach ($data as $key => $value) {
                $text .= ucfirst(str_replace('_', ' ', $key)) . ": " . $value . "\n";
            }
        }
        
        return $text;
    }

    /**
     * Find reports nearby given coordinates
     * @param float $lat
     * @param float $lng
     * @param float $radiusKm
     * @return CActiveRecord[]
     */
    public static function findNearby($lat, $lng, $radiusKm = 10)
    {
        // Using Haversine formula for distance calculation
        $sql = "SELECT *, 
                (6371 * acos(cos(radians(:lat)) * cos(radians(latitude)) * 
                cos(radians(longitude) - radians(:lng)) + 
                sin(radians(:lat)) * sin(radians(latitude)))) AS distance 
                FROM " . self::model()->tableName() . " 
                WHERE latitude IS NOT NULL 
                AND longitude IS NOT NULL 
                HAVING distance < :radius 
                ORDER BY distance";
        
        return self::model()->findAllBySql($sql, array(
            ':lat' => $lat,
            ':lng' => $lng,
            ':radius' => $radiusKm,
        ));
    }

    /**
     * Get category options for dropdown
     * @param bool $includeAll Whether to include "All categories" option
     * @return array
     */
    public static function getCategoryOptions($includeAll = false)
    {
        $options = array(
            'residential' => 'Thiệt hại nhà ở',
            'commercial' => 'Thiệt hại thương mại',
            'infrastructure' => 'Hư hại cơ sở hạ tầng',
            'agriculture' => 'Thiệt hại nông nghiệp',
            'other' => 'Khác',
        );
        
        if ($includeAll) {
            return array('' => 'Tất cả danh mục') + $options;
        }
        
        return $options;
    }

    /**
     * Get status options for dropdown
     * @return array
     */
    public static function getStatusOptions()
    {
        return array(
            'draft' => 'Nháp',
            'submitted' => 'Đã gửi',
            'in_review' => 'Đang xem xét',
            'verified' => 'Đã xác minh',
            'rejected' => 'Đã từ chối',
            'closed' => 'Đã đóng',
        );
    }

    protected function beforeSave()
    {
        if (parent::beforeSave()) {
            // Create version before update (not on insert)
            if (!$this->isNewRecord && $this->getIsAttributeModified()) {
                $this->saveVersion('Auto-save before update', Yii::app()->user->id);
            }
            return true;
        }
        return false;
    }

    /**
     * Check if any attributes were modified
     * @return boolean
     */
    private function getIsAttributeModified()
    {
        $modified = array('title', 'description', 'category', 'status', 'address', 'data_json');
        foreach ($modified as $attr) {
            if ($this->getOldAttribute($attr) != $this->getAttribute($attr)) {
                return true;
            }
        }
        return false;
    }
}
