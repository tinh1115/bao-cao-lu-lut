<?php

class ReportController extends Controller
{
    public $layout = '//layouts/column2';

    public function filters()
    {
        return array(
            'accessControl',
        );
    }

    public function accessRules()
    {
        return array(
            array('allow',
                'actions' => array('view', 'list'),
                'users' => array('*'),
            ),
            array('allow',
                'actions' => array('create', 'update', 'delete', 'export', 'nearby'),
                'users' => array('@'),
            ),
            array('deny',
                'users' => array('*'),
            ),
        );
    }

    /**
     * Display list of reports
     */
    public function actionList()
    {
        $criteria = new CDbCriteria();
        
        // Filter by category
        if (isset($_GET['category']) && $_GET['category']) {
            $criteria->compare('category', $_GET['category']);
        }
        
        // Filter by status
        if (isset($_GET['status']) && $_GET['status']) {
            $criteria->compare('status', $_GET['status']);
        }
        
        // Search by title or description
        if (isset($_GET['q']) && $_GET['q']) {
            $criteria->addSearchCondition('title', $_GET['q'], true, 'OR');
            $criteria->addSearchCondition('description', $_GET['q'], true, 'OR');
        }
        
        // Only show own reports for regular users
        if (!Yii::app()->user->checkAccess('inspector') && !Yii::app()->user->checkAccess('admin')) {
            $criteria->compare('user_id', Yii::app()->user->id);
        }
        
        $criteria->order = 'created_at DESC';
        
        $dataProvider = new CActiveDataProvider('Report', array(
            'criteria' => $criteria,
            'pagination' => array(
                'pageSize' => 20,
            ),
        ));
        
        $this->render('list', array(
            'dataProvider' => $dataProvider,
        ));
    }

    /**
     * View single report
     */
    public function actionView($id)
    {
        $model = $this->loadModel($id);
        
        // Check access - public reports or own reports or inspectors/admins
        if (!$model->is_public && $model->user_id != Yii::app()->user->id) {
            if (!Yii::app()->user->checkAccess('inspector') && !Yii::app()->user->checkAccess('admin')) {
                throw new CHttpException(403, 'You do not have permission to view this report.');
            }
        }
        
        $this->render('view', array(
            'model' => $model,
        ));
    }

    /**
     * Create new report
     */
    public function actionCreate()
    {
        $model = new Report();
        $model->user_id = Yii::app()->user->id;
        $model->status = 'submitted';

        if (isset($_POST['Report'])) {
            $model->attributes = $_POST['Report'];
            
            // Handle additional data
            if (isset($_POST['ReportData'])) {
                $model->setData($_POST['ReportData']);
            }
            
            // Sanitize description
            if ($model->description) {
                $purifier = new CHtmlPurifier();
                $model->description = $purifier->purify($model->description);
            }
            
            if ($model->save()) {
                // Handle file uploads
                $uploadedFiles = CUploadedFile::getInstances($model, 'uploadedFiles');
                if ($uploadedFiles) {
                    foreach ($uploadedFiles as $file) {
                        $asset = Asset::uploadFile($file, Yii::app()->user->id, $model->id);
                        if (!$asset) {
                            Yii::app()->user->setFlash('warning', 'Some files failed to upload.');
                        }
                    }
                }
                
                Yii::app()->user->setFlash('success', 'Report created successfully.');
                $this->redirect(array('view', 'id' => $model->id));
            }
        }

        $this->render('create', array(
            'model' => $model,
        ));
    }

    /**
     * Update existing report
     */
    public function actionUpdate($id)
    {
        $model = $this->loadModel($id);
        
        // Check permission
        $user = User::model()->findByPk(Yii::app()->user->id);
        if (!$user->canEditReport($model)) {
            throw new CHttpException(403, 'You do not have permission to edit this report.');
        }

        if (isset($_POST['Report'])) {
            $note = isset($_POST['versionNote']) ? $_POST['versionNote'] : 'Updated report';
            
            // Save version before update
            $model->saveVersion($note, Yii::app()->user->id);
            
            $model->attributes = $_POST['Report'];
            
            // Handle additional data
            if (isset($_POST['ReportData'])) {
                $model->setData($_POST['ReportData']);
            }
            
            // Sanitize description
            if ($model->description) {
                $purifier = new CHtmlPurifier();
                $model->description = $purifier->purify($model->description);
            }
            
            if ($model->save()) {
                // Handle new file uploads
                $uploadedFiles = CUploadedFile::getInstances($model, 'uploadedFiles');
                if ($uploadedFiles) {
                    foreach ($uploadedFiles as $file) {
                        Asset::uploadFile($file, Yii::app()->user->id, $model->id);
                    }
                }
                
                Yii::app()->user->setFlash('success', 'Report updated successfully.');
                $this->redirect(array('view', 'id' => $model->id));
            }
        }

        $this->render('update', array(
            'model' => $model,
        ));
    }

    /**
     * Delete report
     */
    public function actionDelete($id)
    {
        $model = $this->loadModel($id);
        
        // Check permission
        $user = User::model()->findByPk(Yii::app()->user->id);
        if (!$user->hasRole('admin') && $model->user_id != Yii::app()->user->id) {
            throw new CHttpException(403, 'You do not have permission to delete this report.');
        }

        // Delete associated assets from blob storage
        foreach ($model->assets as $asset) {
            $asset->deleteWithBlob();
        }
        
        $model->delete();
        
        Yii::app()->user->setFlash('success', 'Report deleted successfully.');
        
        if (!isset($_GET['ajax'])) {
            $this->redirect(isset($_POST['returnUrl']) ? $_POST['returnUrl'] : array('list'));
        }
    }

    /**
     * Find reports nearby location
     */
    public function actionNearby()
    {
        $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
        $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
        $radius = isset($_GET['radius']) ? (float)$_GET['radius'] : 10;
        
        if (!$lat || !$lng) {
            throw new CHttpException(400, 'Latitude and longitude required.');
        }
        
        $reports = Report::findNearby($lat, $lng, $radius);
        
        $this->render('nearby', array(
            'reports' => $reports,
            'lat' => $lat,
            'lng' => $lng,
            'radius' => $radius,
        ));
    }

    /**
     * Load model by ID
     * @param integer $id
     * @return Report
     * @throws CHttpException
     */
    public function loadModel($id)
    {
        $model = Report::model()->findByPk($id);
        if ($model === null) {
            throw new CHttpException(404, 'The requested report does not exist.');
        }
        return $model;
    }
}
