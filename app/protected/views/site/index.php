<?php
/* @var $this SiteController */
/* @var $recentReports Report[] */
/* @var $totalReports integer */
/* @var $submittedCount integer */
/* @var $verifiedCount integer */
/* @var $categoryStats array */
/* @var $status array */

$this->pageTitle='Báo Cáo Lũ Lụt - Hệ thống Ghi nhận Thiệt hại Lũ lụt';
?>

<!-- Hero Section -->
<div class="card text-white mb-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #6d28d9 100%); border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
	<div class="card-body py-5">
		<h1 class="display-4 mb-3 fw-bold">
			<i class="bi bi-water"></i> Báo Cáo Lũ Lụt
		</h1>
		<p class="lead mb-0">Hệ thống Ghi nhận Thiệt hại và Hỗ trợ Khắc phục Lũ lụt</p>
	</div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
	<div class="col-lg-4 col-md-6 mb-3">
		<div class="card h-100 border-start border-primary border-4">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-center">
					<div>
						<h6 class="text-muted mb-1">Tổng số báo cáo</h6>
						<h2 class="mb-0 text-primary"><?php echo isset($totalReports) ? $totalReports : 0; ?></h2>
					</div>
					<div class="bg-primary bg-opacity-10 rounded-circle p-3">
						<i class="bi bi-file-text-fill text-primary fs-2"></i>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<div class="col-lg-4 col-md-6 mb-3">
		<div class="card h-100 border-start border-warning border-4">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-center">
					<div>
						<h6 class="text-muted mb-1">Đang chờ xác minh</h6>
						<h2 class="mb-0 text-warning"><?php echo isset($submittedCount) ? $submittedCount : 0; ?></h2>
					</div>
					<div class="bg-warning bg-opacity-10 rounded-circle p-3">
						<i class="bi bi-clock-fill text-warning fs-2"></i>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<div class="col-lg-4 col-md-6 mb-3">
		<div class="card h-100 border-start border-success border-4">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-center">
					<div>
						<h6 class="text-muted mb-1">Đã xác minh</h6>
						<h2 class="mb-0 text-success"><?php echo isset($verifiedCount) ? $verifiedCount : 0; ?></h2>
					</div>
					<div class="bg-success bg-opacity-10 rounded-circle p-3">
						<i class="bi bi-check-circle-fill text-success fs-2"></i>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Quick Actions -->
<div class="card mb-4">
	<div class="card-header bg-white">
		<h5 class="mb-0"><i class="bi bi-lightning-fill text-warning"></i> Thao tác nhanh</h5>
	</div>
	<div class="card-body">
		<div class="d-flex flex-wrap gap-2">
			<?php if (!Yii::app()->user->isGuest): ?>
				<a href="<?php echo $this->createUrl('report/create'); ?>" class="btn btn-primary">
					<i class="bi bi-plus-circle-fill"></i> Tạo báo cáo mới
				</a>
				<a href="<?php echo $this->createUrl('report/list'); ?>" class="btn btn-secondary">
					<i class="bi bi-list-ul"></i> Xem báo cáo của tôi
				</a>
			<?php else: ?>
				<a href="<?php echo $this->createUrl('site/login'); ?>" class="btn btn-primary">
					<i class="bi bi-box-arrow-in-right"></i> Đăng nhập để tạo báo cáo
				</a>
			<?php endif; ?>
			<a href="<?php echo $this->createUrl('report/list'); ?>" class="btn btn-outline-primary">
				<i class="bi bi-map-fill"></i> Xem tất cả báo cáo
			</a>
		</div>
	</div>
</div>

<!-- Category Statistics -->
<?php if (isset($categoryStats) && !empty($categoryStats)): ?>
<div class="card mb-4">
	<div class="card-header bg-white">
		<h5 class="mb-0"><i class="bi bi-bar-chart-fill text-info"></i> Thống kê theo loại</h5>
	</div>
	<div class="card-body">
		<div class="row g-3">
			<?php foreach ($categoryStats as $category => $count): ?>
			<div class="col-lg-3 col-md-4 col-sm-6">
				<div class="card bg-light h-100">
					<div class="card-body text-center">
						<h3 class="mb-1 text-dark"><?php echo $count; ?></h3>
						<p class="mb-0 small text-muted"><?php echo CHtml::encode($category); ?></p>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</div>
<?php endif; ?>

<!-- Recent Reports -->
<?php if (isset($recentReports) && count($recentReports) > 0): ?>
<div class="card">
	<div class="card-header bg-white">
		<h5 class="mb-0"><i class="bi bi-clock-history text-primary"></i> Báo cáo gần đây</h5>
	</div>
	<div class="card-body">
		<div class="list-group list-group-flush">
			<?php foreach ($recentReports as $report): ?>
			<div class="list-group-item px-0">
				<div class="d-flex justify-content-between align-items-start mb-2">
					<h6 class="mb-1">
						<a href="<?php echo $this->createUrl('report/view', array('id' => $report->id)); ?>" class="text-decoration-none">
							<?php echo CHtml::encode($report->title ? $report->title : 'Báo cáo #' . $report->id); ?>
						</a>
					</h6>
					<span class="badge rounded-pill <?php echo $report->status === 'verified' ? 'bg-success' : ($report->status === 'submitted' ? 'bg-warning' : 'bg-secondary'); ?>">
						<?php 
						$statusOptions = Report::getStatusOptions();
						echo isset($statusOptions[$report->status]) ? $statusOptions[$report->status] : $report->status;
						?>
					</span>
				</div>
				<div class="small text-muted mb-2">
					<i class="bi bi-geo-alt-fill"></i> <?php echo CHtml::encode($report->address); ?> •
					<i class="bi bi-folder-fill"></i> <?php $opts = Report::getCategoryOptions(); echo isset($opts[$report->category]) ? $opts[$report->category] : ucfirst($report->category); ?> •
					<i class="bi bi-clock-fill"></i> <?php echo date('d/m/Y', strtotime($report->created_at)); ?>
				</div>
				<?php if ($report->description): ?>
				<p class="mb-0 text-muted">
					<?php echo CHtml::encode(substr($report->description, 0, 150)); ?><?php echo strlen($report->description) > 150 ? '...' : ''; ?>
				</p>
				<?php endif; ?>
			</div>
			<?php endforeach; ?>
		</div>
		<div class="text-center mt-3">
			<a href="<?php echo $this->createUrl('report/list'); ?>" class="btn btn-outline-primary btn-sm">
				Xem tất cả báo cáo <i class="bi bi-arrow-right"></i>
			</a>
		</div>
	</div>
</div>
<?php endif; ?>

<!-- System Status -->
<div class="card mt-4">
	<div class="card-header bg-white">
		<h6 class="mb-0"><i class="bi bi-gear-fill"></i> Trạng thái hệ thống</h6>
	</div>
	<div class="card-body">
		<div class="row g-3">
			<div class="col-md-4">
				<div class="d-flex align-items-center">
					<i class="bi bi-database-fill fs-4 me-2 <?php echo strpos($status['mysql'], 'Đã kết nối') !== false ? 'text-success' : 'text-danger'; ?>"></i>
					<div>
						<small class="text-muted">MySQL</small><br>
						<strong class="<?php echo strpos($status['mysql'], 'Đã kết nối') !== false ? 'text-success' : 'text-danger'; ?>">
							<?php echo $status['mysql']; ?>
						</strong>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="d-flex align-items-center">
					<i class="bi bi-hdd-fill fs-4 me-2 <?php echo strpos($status['redis'], 'Đã kết nối') !== false ? 'text-success' : 'text-danger'; ?>"></i>
					<div>
						<small class="text-muted">Redis</small><br>
						<strong class="<?php echo strpos($status['redis'], 'Đã kết nối') !== false ? 'text-success' : 'text-danger'; ?>">
							<?php echo $status['redis']; ?>
						</strong>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="d-flex align-items-center">
				<i class="bi bi-cloud-fill fs-4 me-2 <?php echo strpos($status['blob'], 'Đã cấu hình') !== false ? 'text-success' : 'text-danger'; ?>"></i>
				<div>
					<small class="text-muted d-block">Azure Blob</small>
					<strong class="<?php echo strpos($status['blob'], 'Đã cấu hình') !== false ? 'text-success' : 'text-danger'; ?>">
							<?php echo $status['blob']; ?>
						</strong>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
