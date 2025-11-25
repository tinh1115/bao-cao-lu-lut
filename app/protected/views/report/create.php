<?php
/* @var $this ReportController */
/* @var $model Report */

$this->pageTitle = 'Tạo báo cáo mới - Báo Cáo Lũ Lụt';
$this->breadcrumbs = array(
	'Báo cáo' => array('list'),
	'Tạo báo cáo mới',
);
?>

<div class="row justify-content-center">
	<div class="col-lg-8">
		<div class="mb-4">
			<h2 class="text-primary"><i class="bi bi-file-plus-fill"></i> Tạo báo cáo lũ lụt mới</h2>
			<p class="text-muted">
				Vui lòng cung cấp thông tin chi tiết về thiệt hại do lũ lụt. Tất cả các trường có dấu <span class="text-danger">*</span> là bắt buộc.
			</p>
		</div>

		<?php echo $this->renderPartial('_form', array('model' => $model)); ?>
	</div>
</div>
