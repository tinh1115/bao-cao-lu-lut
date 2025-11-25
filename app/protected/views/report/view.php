<?php
/* @var $this ReportController */
/* @var $model Report */

$this->pageTitle = ($model->title ? $model->title : 'Báo cáo #' . $model->id) . ' - Báo Cáo Lũ Lụt';
$this->breadcrumbs = array(
	'Báo cáo' => array('list'),
	$model->title ? $model->title : 'Báo cáo #' . $model->id,
);

$categoryOpts = Report::getCategoryOptions();
$statusOptions = Report::getStatusOptions();
?>

<div class="card">
	<!-- Header -->
	<div class="card-header bg-white border-bottom border-primary border-3">
		<div class="d-flex justify-content-between align-items-start mb-3">
			<h3 class="mb-0">
				<?php echo CHtml::encode($model->title ? $model->title : 'Báo cáo #' . $model->id); ?>
			</h3>
			<div class="d-flex gap-2 flex-wrap">
				<span class="badge rounded-pill fs-6 <?php echo $model->status === 'verified' ? 'bg-success' : ($model->status === 'submitted' ? 'bg-warning text-dark' : 'bg-secondary'); ?>">
					<?php echo isset($statusOptions[$model->status]) ? $statusOptions[$model->status] : $model->status; ?>
				</span>
				<?php if ($model->is_public): ?>
				<span class="badge rounded-pill fs-6 bg-info">
					<i class="bi bi-globe"></i> Công khai
				</span>
				<?php endif; ?>
			</div>
		</div>
		
		<div class="text-muted">
			<i class="bi bi-folder-fill text-primary"></i> <?php echo isset($categoryOpts[$model->category]) ? $categoryOpts[$model->category] : ucfirst($model->category); ?> •
			<i class="bi bi-person-fill text-success"></i> <?php echo CHtml::encode($model->submitter->name); ?> •
			<i class="bi bi-clock-fill text-warning"></i> <?php echo date('d/m/Y H:i', strtotime($model->created_at)); ?>
		</div>
	</div>

	<!-- Actions -->
	<?php if (!Yii::app()->user->isGuest && ($model->user_id == Yii::app()->user->id || Yii::app()->user->getState('role') === 'admin')): ?>
	<div class="card-body bg-light border-bottom">
		<div class="d-flex gap-2 flex-wrap">
			<a href="<?php echo $this->createUrl('update', array('id' => $model->id)); ?>" class="btn btn-warning">
				<i class="bi bi-pencil-fill"></i> Chỉnh sửa
			</a>
			<?php if (Yii::app()->user->getState('role') === 'admin'): ?>
			<a href="<?php echo $this->createUrl('delete', array('id' => $model->id)); ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa báo cáo này?');" class="btn btn-secondary">
				<i class="bi bi-trash-fill"></i> Xóa
			</a>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>

	<div class="card-body">
		<!-- Location -->
		<div class="mb-4">
			<h5 class="border-bottom pb-2"><i class="bi bi-geo-alt-fill text-danger"></i> Vị trí</h5>
			<div class="bg-light p-3 rounded">
				<p class="mb-2"><strong>Địa chỉ:</strong> <?php echo CHtml::encode($model->address); ?></p>
				<?php if ($model->latitude && $model->longitude): ?>
				<p class="mb-2">
					<strong>Tọa độ:</strong> <?php echo $model->latitude; ?>, <?php echo $model->longitude; ?>
					<a href="https://www.google.com/maps?q=<?php echo $model->latitude; ?>,<?php echo $model->longitude; ?>" target="_blank" class="btn btn-sm btn-primary ms-2">
						<i class="bi bi-map"></i> Xem trên Google Maps
					</a>
				</p>
				<!-- Embedded Map -->
				<div class="ratio ratio-16x9 mt-3">
					<iframe 
						src="https://www.google.com/maps?q=<?php echo $model->latitude; ?>,<?php echo $model->longitude; ?>&output=embed" 
						style="border:0; border-radius: 8px;" 
						allowfullscreen="" 
						loading="lazy" 
						referrerpolicy="no-referrer-when-downgrade">
					</iframe>
				</div>
				<?php else: ?>
				<p class="mb-0 text-muted"><em>Không có tọa độ</em></p>
				<?php endif; ?>
			</div>
		</div>

		<!-- Description -->
		<?php if ($model->description): ?>
		<div class="mb-4">
			<h5 class="border-bottom pb-2"><i class="bi bi-file-text-fill text-primary"></i> Mô tả</h5>
			<div class="bg-light p-3 rounded">
				<?php echo nl2br(CHtml::encode($model->description)); ?>
			</div>
		</div>
	<?php endif; ?>		<!-- Additional Data -->
		<?php $data = $model->getData(); if (!empty($data)): ?>
		<div class="mb-4">
			<h5 class="border-bottom pb-2"><i class="bi bi-info-circle-fill text-info"></i> Thông tin bổ sung</h5>
			<div class="bg-light p-3 rounded">
				<div class="row">
					<?php foreach ($data as $key => $value): ?>
					<div class="col-md-6 mb-2">
						<strong><?php echo CHtml::encode(ucfirst(str_replace('_', ' ', $key))); ?>:</strong>
						<?php echo CHtml::encode(is_array($value) ? json_encode($value) : $value); ?>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<!-- Version History -->
		<?php if (count($model->versions) > 1): ?>
		<div class="mb-4">
			<h5 class="border-bottom pb-2"><i class="bi bi-clock-history"></i> Lịch sử phiên bản (<?php echo count($model->versions); ?>)</h5>
			<div style="max-height: 400px; overflow-y: auto;">
				<div class="list-group">
					<?php foreach ($model->versions as $version): ?>
					<div class="list-group-item">
						<div class="d-flex w-100 justify-content-between mb-2">
							<h6 class="mb-0">Phiên bản <?php echo $version->version_number; ?></h6>
							<small class="text-muted">
								<?php echo date('d/m/Y H:i', strtotime($version->created_at)); ?>
							</small>
						</div>
						<p class="mb-1 small">
							<i class="bi bi-person"></i> <?php echo CHtml::encode($version->changedBy ? $version->changedBy->name : 'Hệ thống'); ?>
						</p>
						<?php if ($version->change_summary): ?>
						<p class="mb-0 small text-muted">
							<?php echo CHtml::encode($version->change_summary); ?>
						</p>
						<?php endif; ?>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<!-- Back Button -->
		<div class="mt-4 pt-3 border-top">
			<a href="<?php echo $this->createUrl('list'); ?>" class="btn btn-outline-primary">
				<i class="bi bi-arrow-left"></i> Quay lại danh sách
			</a>
		</div>
	</div>
</div>
