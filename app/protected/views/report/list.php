<?php
/* @var $this ReportController */
/* @var $dataProvider CActiveDataProvider */
/* @var $model Report */

$this->pageTitle = 'Danh sách báo cáo - Báo Cáo Lũ Lụt';
$this->breadcrumbs = array('Báo cáo');
?>

<div class="card mb-4">
	<div class="card-header bg-white d-flex justify-content-between align-items-center">
		<h4 class="mb-0"><i class="bi bi-list-ul"></i> Danh sách báo cáo lũ lụt</h4>
		<?php if (!Yii::app()->user->isGuest): ?>
		<a href="<?php echo $this->createUrl('create'); ?>" class="btn btn-primary">
			<i class="bi bi-plus-circle-fill"></i> Tạo báo cáo mới
		</a>
		<?php endif; ?>
	</div>

	<!-- Filters -->
	<div class="card-body bg-light">
		<form method="get" action="<?php echo $this->createUrl('list'); ?>">
			<div class="row g-3">
				<div class="col-md-3">
					<label class="form-label fw-bold">Loại báo cáo</label>
					<select name="category" class="form-select">
						<?php foreach (Report::getCategoryOptions(true) as $key => $label): ?>
						<option value="<?php echo $key; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $key) ? 'selected' : ''; ?>>
							<?php echo $label; ?>
						</option>
						<?php endforeach; ?>
					</select>
				</div>
				
				<div class="col-md-3">
					<label class="form-label fw-bold">Trạng thái</label>
					<select name="status" class="form-select">
						<option value="">Tất cả trạng thái</option>
						<?php 
						$statusOpts = array('submitted' => 'Đã gửi', 'verified' => 'Đã xác minh', 'archived' => 'Đã lưu trữ');
						foreach ($statusOpts as $key => $label): 
						?>
						<option value="<?php echo $key; ?>" <?php echo (isset($_GET['status']) && $_GET['status'] == $key) ? 'selected' : ''; ?>>
							<?php echo $label; ?>
						</option>
						<?php endforeach; ?>
					</select>
				</div>
				
				<div class="col-md-4">
					<label class="form-label fw-bold">Tìm kiếm</label>
					<input type="text" name="q" value="<?php echo isset($_GET['q']) ? CHtml::encode($_GET['q']) : ''; ?>" placeholder="Tìm theo tiêu đề, mô tả..." class="form-control">
				</div>
				
				<div class="col-md-2 d-flex align-items-end">
					<button type="submit" class="btn btn-primary w-100">
						<i class="bi bi-search"></i> Lọc
					</button>
				</div>
			</div>
		</form>
	</div>
</div>

<!-- Reports List -->
<?php if ($dataProvider->itemCount > 0): ?>
<div class="row">
	<?php foreach ($dataProvider->getData() as $report): ?>
	<div class="col-12 mb-3">
		<div class="card h-100 border-0 shadow-sm hover-shadow">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-start mb-3">
					<h5 class="card-title mb-0">
						<a href="<?php echo $this->createUrl('view', array('id' => $report->id)); ?>" class="text-decoration-none">
							<?php echo CHtml::encode($report->title ? $report->title : 'Báo cáo #' . $report->id); ?>
						</a>
					</h5>
					<div class="d-flex gap-2 flex-wrap justify-content-end">
					<span class="badge rounded-pill <?php echo $report->status === 'verified' ? 'bg-success' : ($report->status === 'submitted' ? 'bg-warning text-dark' : 'bg-secondary'); ?>">
						<?php 
						$statusOptions = Report::getStatusOptions();
						echo isset($statusOptions[$report->status]) ? $statusOptions[$report->status] : $report->status;
						?>
					</span>
						<?php if ($report->is_public): ?>
						<span class="badge rounded-pill bg-info">
							<i class="bi bi-globe"></i> Công khai
						</span>
						<?php endif; ?>
					</div>
				</div>
				
				<div class="text-muted small mb-2">
					<i class="bi bi-geo-alt-fill text-danger"></i> <?php echo CHtml::encode($report->address); ?>
				</div>
				
				<div class="text-muted small mb-3">
					<i class="bi bi-folder-fill text-primary"></i> <?php $opts = Report::getCategoryOptions(); echo isset($opts[$report->category]) ? $opts[$report->category] : ucfirst($report->category); ?> •
					<i class="bi bi-person-fill text-success"></i> <?php echo CHtml::encode($report->submitter->name); ?> •
					<i class="bi bi-clock-fill text-warning"></i> <?php echo date('d/m/Y H:i', strtotime($report->created_at)); ?>
				</div>
				
				<?php if ($report->description): ?>
				<p class="card-text text-muted mb-3">
					<?php echo CHtml::encode(substr($report->description, 0, 200)); ?><?php echo strlen($report->description) > 200 ? '...' : ''; ?>
				</p>
				<?php endif; ?>
				
				<div class="d-flex gap-2 flex-wrap">
					<a href="<?php echo $this->createUrl('view', array('id' => $report->id)); ?>" class="btn btn-sm btn-outline-primary">
						<i class="bi bi-eye-fill"></i> Xem chi tiết
					</a>
					<?php if (!Yii::app()->user->isGuest && ($report->user_id == Yii::app()->user->id || Yii::app()->user->getState('role') === 'admin')): ?>
					<a href="<?php echo $this->createUrl('update', array('id' => $report->id)); ?>" class="btn btn-sm btn-outline-warning">
						<i class="bi bi-pencil-fill"></i> Chỉnh sửa
					</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<?php endforeach; ?>
</div>

<!-- Pagination -->
<div class="d-flex justify-content-center mt-4">
	<?php $this->widget('CLinkPager', array(
		'pages' => $dataProvider->pagination,
		'header' => '',
		'htmlOptions' => array('class' => 'pagination'),
		'selectedPageCssClass' => 'active',
		'hiddenPageCssClass' => 'disabled',
	)); ?>
</div>
<?php else: ?>
<div class="card">
	<div class="card-body text-center py-5">
		<i class="bi bi-inbox fs-1 text-muted"></i>
		<h5 class="mt-3 text-muted">Không tìm thấy báo cáo nào</h5>
		<?php if (!Yii::app()->user->isGuest): ?>
		<a href="<?php echo $this->createUrl('create'); ?>" class="btn btn-primary mt-3">
			<i class="bi bi-plus-circle-fill"></i> Tạo báo cáo đầu tiên
		</a>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<style>
.hover-shadow {
	transition: all 0.3s ease;
}
.hover-shadow:hover {
	box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
	transform: translateY(-2px);
}
</style>
