<?php /* @var $this Controller */ ?>
<!DOCTYPE html>
<html lang="vi">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="language" content="vi">
	
	<!-- Favicon -->
	<link rel="apple-touch-icon" sizes="180x180" href="<?php echo Yii::app()->request->baseUrl; ?>/apple-touch-icon.png">
	<link rel="icon" type="image/png" sizes="32x32" href="<?php echo Yii::app()->request->baseUrl; ?>/favicon-32x32.png">
	<link rel="icon" type="image/png" sizes="16x16" href="<?php echo Yii::app()->request->baseUrl; ?>/favicon-16x16.png">
	<link rel="manifest" href="<?php echo Yii::app()->request->baseUrl; ?>/site.webmanifest">
	<link rel="icon" type="image/x-icon" href="<?php echo Yii::app()->request->baseUrl; ?>/favicon.ico">

	<!-- Bootstrap 5 CSS -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
	
	<!-- Custom CSS -->
	<style>
		:root {
			--primary-color: #2563eb;
			--secondary-color: #64748b;
			--success-color: #10b981;
			--warning-color: #f59e0b;
			--danger-color: #ef4444;
			--dark-color: #1e293b;
		}
		
		body {
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
			background-color: #f8fafc;
			color: #334155;
		}
		
		.navbar {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			box-shadow: 0 2px 4px rgba(0,0,0,0.1);
		}
		
		.navbar-brand {
			font-weight: 700;
			font-size: 1.5rem;
		}
		
		.nav-link {
			font-weight: 500;
			transition: all 0.3s;
		}
		
		.nav-link:hover {
			transform: translateY(-2px);
		}
		
		.card {
			border: none;
			border-radius: 12px;
			box-shadow: 0 1px 3px rgba(0,0,0,0.1);
			transition: all 0.3s;
		}
		
		.card:hover {
			box-shadow: 0 4px 12px rgba(0,0,0,0.15);
		}
		
		.btn {
			border-radius: 8px;
			font-weight: 500;
			padding: 0.5rem 1.5rem;
			transition: all 0.3s;
		}
		
		.btn:hover {
			transform: translateY(-2px);
			box-shadow: 0 4px 8px rgba(0,0,0,0.15);
		}
		
		.footer {
			background-color: #1e293b;
			color: #94a3b8;
			padding: 2rem 0;
			margin-top: 3rem;
		}
		
		.breadcrumb {
			background-color: transparent;
			padding: 1rem 0;
		}
		
		@media (max-width: 768px) {
			.navbar-brand {
				font-size: 1.2rem;
			}
			
			.card {
				margin-bottom: 1rem;
			}
		}
	</style>

	<title><?php echo CHtml::encode($this->pageTitle); ?></title>
</head>

<body>
	<!-- Navigation -->
	<nav class="navbar navbar-expand-lg navbar-dark">
		<div class="container">
			<a class="navbar-brand" href="<?php echo Yii::app()->homeUrl; ?>">
				<i class="bi bi-water"></i> Báo Cáo Lũ Lụt
			</a>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse" id="navbarNav">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item">
						<a class="nav-link" href="<?php echo $this->createUrl('/site/index'); ?>">
							<i class="bi bi-house-fill"></i> Trang chủ
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" href="<?php echo $this->createUrl('/report/list'); ?>">
							<i class="bi bi-list-ul"></i> Danh sách báo cáo
						</a>
					</li>
					<?php if (!Yii::app()->user->isGuest): ?>
					<li class="nav-item">
						<a class="nav-link" href="<?php echo $this->createUrl('/report/create'); ?>">
							<i class="bi bi-plus-circle-fill"></i> Tạo báo cáo
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" href="<?php echo $this->createUrl('/site/logout'); ?>">
							<i class="bi bi-box-arrow-right"></i> Đăng xuất (<?php echo Yii::app()->user->name; ?>)
						</a>
					</li>
					<?php else: ?>
					<li class="nav-item">
						<a class="nav-link" href="<?php echo $this->createUrl('/site/login'); ?>">
							<i class="bi bi-box-arrow-in-right"></i> Đăng nhập
						</a>
					</li>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</nav>

	<!-- Main Content -->
	<div class="container mt-4 mb-4">
		<?php if(isset($this->breadcrumbs)):?>
			<nav aria-label="breadcrumb">
				<ol class="breadcrumb">
					<li class="breadcrumb-item"><a href="<?php echo Yii::app()->homeUrl; ?>">Trang chủ</a></li>
					<?php foreach($this->breadcrumbs as $label => $url): ?>
						<?php if(is_string($label) || is_array($url)): ?>
							<li class="breadcrumb-item"><a href="<?php echo is_array($url) ? $this->createUrl($url[0], array_slice($url, 1)) : $url; ?>"><?php echo CHtml::encode($label); ?></a></li>
						<?php else: ?>
							<li class="breadcrumb-item active" aria-current="page"><?php echo CHtml::encode($url); ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ol>
			</nav>
		<?php endif?>

		<?php if(Yii::app()->user->hasFlash('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<i class="bi bi-check-circle-fill"></i> <?php echo Yii::app()->user->getFlash('success'); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
		<?php endif; ?>

		<?php if(Yii::app()->user->hasFlash('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<i class="bi bi-exclamation-triangle-fill"></i> <?php echo Yii::app()->user->getFlash('error'); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
		<?php endif; ?>

		<?php echo $content; ?>
	</div>

	<!-- Footer -->
	<footer class="footer">
		<div class="container">
			<div class="row">
			<div class="col-md-6">
				<h5><i class="bi bi-water"></i> Báo Cáo Lũ Lụt</h5>
				<p class="mb-0">Hệ thống Ghi nhận Thiệt hại và Hỗ trợ Khắc phục Lũ lụt</p>
				</div>
			<div class="col-md-6 text-md-end">
				<p class="mb-0">© <?php echo date('Y'); ?> Báo Cáo Lũ Lụt. Tất cả quyền được bảo lưu.</p>
				<p class="mb-0 small">
					Dự án mẫu được phát triển bởi <strong>Tinh Dang</strong><br>
					Ứng tuyển vị trí <strong>Senior PHP Developer (Yii 1, PHP 8.2)</strong> tại <strong>FPT Software</strong>
				</p>
			</div>
			</div>
		</div>
	</footer>

	<!-- Bootstrap 5 JS -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
