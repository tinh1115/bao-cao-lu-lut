<?php
/* @var $this ReportController */
/* @var $model Report */

$this->pageTitle = 'Chỉnh sửa báo cáo - ' . ($model->title ? $model->title : 'Báo cáo #' . $model->id) . ' - Báo Cáo Lũ Lụt';
$this->breadcrumbs = array(
	'Báo cáo' => array('list'),
	$model->title ? $model->title : 'Báo cáo #' . $model->id => array('view', 'id' => $model->id),
	'Chỉnh sửa',
);
?>

<div class="row justify-content-center">
	<div class="col-lg-8">
		<div class="mb-4">
			<h2 class="text-warning"><i class="bi bi-pencil-square"></i> Chỉnh sửa báo cáo lũ lụt</h2>
			<p class="text-muted">
				Đang chỉnh sửa: <strong><?php echo CHtml::encode($model->title ? $model->title : 'Báo cáo #' . $model->id); ?></strong>
			</p>
		</div>

		<?php if (false && count($model->assets) > 0): ?>
		<div class="alert alert-warning">
			<h5 class="alert-heading"><i class="bi bi-paperclip"></i> Tệp đính kèm hiện tại (<?php echo count($model->assets); ?>)</h5>
			<div class="d-flex gap-2 flex-wrap mb-2">
				<?php foreach ($model->assets as $asset): ?>
				<span class="badge bg-light text-dark border">
					<?php echo CHtml::encode($asset->file_name); ?>
				</span>
				<?php endforeach; ?>
			</div>
			<small class="mb-0">
				<i class="bi bi-info-circle"></i> Lưu ý: Để thêm hoặc xóa tệp đính kèm, vui lòng xem báo cáo và quản lý từng tệp riêng lẻ.
			</small>
		</div>
		<?php endif; ?>

		<?php echo $this->renderPartial('_form', array('model' => $model)); ?>
	</div>
</div>
