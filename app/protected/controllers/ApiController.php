<?php

class ApiController extends CController
{
    /**
     * Disable CSRF validation for API
     */
    public function init()
    {
        parent::init();
        Yii::app()->request->enableCsrfValidation = false;
    }

    /**
     * API action to create report (for mobile apps)
     * Expects JSON payload or multipart form data
     */
    public function actionReportCreate()
    {
        header('Content-Type: application/json');
        
        try {
            // Get data from JSON or POST
            $data = file_get_contents('php://input');
            $json = json_decode($data, true);
            
            if (!$json) {
                $json = $_POST;
            }
            
            // Basic authentication (in production use OAuth/JWT)
            if (!isset($json['api_key']) || $json['api_key'] !== 'floodcare_demo_key') {
                echo CJSON::encode(array('success' => false, 'error' => 'Invalid API key'));
                return;
            }
            
            // Find or create user by email
            $userEmail = isset($json['email']) ? $json['email'] : null;
            if (!$userEmail) {
                echo CJSON::encode(array('success' => false, 'error' => 'Email required'));
                return;
            }
            
            $user = User::model()->findByAttributes(array('email' => $userEmail));
            if (!$user) {
                // Auto-create user for API submissions
                $user = new User();
                $user->username = substr($userEmail, 0, strpos($userEmail, '@')) . rand(100, 999);
                $user->email = $userEmail;
                $user->setPassword(bin2hex(random_bytes(16)));
                $user->role = 'user';
                if (!$user->save()) {
                    echo CJSON::encode(array('success' => false, 'error' => 'Failed to create user'));
                    return;
                }
            }
            
            // Create report
            $report = new Report();
            $report->user_id = $user->id;
            $report->title = isset($json['title']) ? $json['title'] : 'Flood Report';
            $report->description = isset($json['description']) ? $json['description'] : '';
            $report->category = isset($json['category']) ? $json['category'] : 'housing';
            $report->location_lat = isset($json['latitude']) ? $json['latitude'] : null;
            $report->location_lng = isset($json['longitude']) ? $json['longitude'] : null;
            $report->address = isset($json['address']) ? $json['address'] : '';
            $report->status = 'submitted';
            
            // Additional data
            if (isset($json['data'])) {
                $report->setData($json['data']);
            }
            
            // Sanitize description
            if ($report->description) {
                $purifier = new CHtmlPurifier();
                $report->description = $purifier->purify($report->description);
            }
            
            if ($report->save()) {
                // Handle file uploads if any
                $uploadedFiles = CUploadedFile::getInstancesByName('files');
                $assetIds = array();
                
                if ($uploadedFiles) {
                    foreach ($uploadedFiles as $file) {
                        $asset = Asset::uploadFile($file, $user->id, $report->id);
                        if ($asset) {
                            $assetIds[] = $asset->id;
                        }
                    }
                }
                
                echo CJSON::encode(array(
                    'success' => true,
                    'report_id' => $report->id,
                    'message' => 'Report created successfully',
                    'asset_ids' => $assetIds,
                ));
            } else {
                echo CJSON::encode(array(
                    'success' => false,
                    'error' => 'Failed to create report',
                    'errors' => $report->errors,
                ));
            }
        } catch (Exception $e) {
            echo CJSON::encode(array(
                'success' => false,
                'error' => $e->getMessage(),
            ));
        }
    }

    /**
     * API action to get reports nearby a location
     * GET parameters: lat, lng, radius (km)
     */
    public function actionReportsNearby()
    {
        header('Content-Type: application/json');
        
        try {
            $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
            $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
            $radius = isset($_GET['radius']) ? (float)$_GET['radius'] : 10;
            
            if (!$lat || !$lng) {
                echo CJSON::encode(array('success' => false, 'error' => 'Latitude and longitude required'));
                return;
            }
            
            $reports = Report::findNearby($lat, $lng, $radius);
            
            $result = array();
            foreach ($reports as $report) {
                $result[] = array(
                    'id' => $report->id,
                    'title' => $report->title,
                    'description' => substr($report->description, 0, 200),
                    'category' => $report->category,
                    'status' => $report->status,
                    'latitude' => $report->location_lat,
                    'longitude' => $report->location_lng,
                    'address' => $report->address,
                    'distance_km' => isset($report->distance) ? round($report->distance, 2) : null,
                    'created_at' => $report->created_at,
                );
            }
            
            echo CJSON::encode(array(
                'success' => true,
                'count' => count($result),
                'reports' => $result,
            ));
        } catch (Exception $e) {
            echo CJSON::encode(array(
                'success' => false,
                'error' => $e->getMessage(),
            ));
        }
    }

    /**
     * API action to get report details
     */
    public function actionReportGet($id)
    {
        header('Content-Type: application/json');
        
        try {
            $report = Report::model()->findByPk($id);
            
            if (!$report) {
                echo CJSON::encode(array('success' => false, 'error' => 'Report not found'));
                return;
            }
            
            // Only return public reports via API or use authentication
            if (!$report->is_public) {
                echo CJSON::encode(array('success' => false, 'error' => 'Report not accessible'));
                return;
            }
            
            $assets = array();
            foreach ($report->assets as $asset) {
                $assets[] = array(
                    'id' => $asset->id,
                    'filename' => $asset->filename,
                    'url' => $asset->getPublicUrl(24),
                    'mime' => $asset->mime,
                    'size' => $asset->getFormattedSize(),
                );
            }
            
            $result = array(
                'id' => $report->id,
                'title' => $report->title,
                'description' => $report->description,
                'category' => $report->category,
                'status' => $report->status,
                'latitude' => $report->location_lat,
                'longitude' => $report->location_lng,
                'address' => $report->address,
                'data' => $report->getData(),
                'assets' => $assets,
                'created_at' => $report->created_at,
                'updated_at' => $report->updated_at,
            );
            
            echo CJSON::encode(array(
                'success' => true,
                'report' => $result,
            ));
        } catch (Exception $e) {
            echo CJSON::encode(array(
                'success' => false,
                'error' => $e->getMessage(),
            ));
        }
    }

    /**
     * API health check
     */
    public function actionHealth()
    {
        header('Content-Type: application/json');
        
        $status = array(
            'status' => 'ok',
            'timestamp' => time(),
            'services' => array(),
        );
        
        // Check database
        try {
            Yii::app()->db->createCommand('SELECT 1')->queryScalar();
            $status['services']['database'] = 'connected';
        } catch (Exception $e) {
            $status['services']['database'] = 'error';
            $status['status'] = 'degraded';
        }
        
        // Check Redis
        try {
            $redis = Yii::app()->cache;
            if ($redis instanceof CRedisCache) {
                $redis->set('health_check', time(), 60);
                $status['services']['redis'] = 'connected';
            } else {
                $status['services']['redis'] = 'not configured';
            }
        } catch (Exception $e) {
            $status['services']['redis'] = 'error';
            $status['status'] = 'degraded';
        }
        
        echo CJSON::encode($status);
    }
}
