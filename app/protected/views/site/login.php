<?php
/* @var $this SiteController */
/* @var $model LoginForm */
/* @var $form CActiveForm  */

$this->pageTitle='Đăng nhập - Báo Cáo Lũ Lụt';
$this->breadcrumbs=array(
	'Đăng nhập',
);
?>

<div class="row justify-content-center">
	<div class="col-lg-5 col-md-7">
		<div class="card shadow-lg">
			<div class="card-body p-5">
				<div class="text-center mb-4">
					<i class="bi bi-droplet-fill text-primary" style="font-size: 3rem;"></i>
					<h2 class="mt-3">Đăng nhập</h2>
					<p class="text-muted">Vui lòng nhập thông tin đăng nhập</p>
				</div>

				<?php $form=$this->beginWidget('CActiveForm', array(
					'id'=>'login-form',
					'enableClientValidation'=>true,
					'clientOptions'=>array(
						'validateOnSubmit'=>true,
					),
				)); ?>

					<div class="mb-3">
						<?php echo $form->labelEx($model,'username', array('class'=>'form-label fw-bold')); ?>
						<?php echo $form->textField($model,'username', array('class'=>'form-control form-control-lg', 'placeholder'=>'Nhập tên đăng nhập')); ?>
						<?php echo $form->error($model,'username', array('class'=>'text-danger small')); ?>
					</div>

					<div class="mb-3">
						<?php echo $form->labelEx($model,'password', array('class'=>'form-label fw-bold')); ?>
						<?php echo $form->passwordField($model,'password', array('class'=>'form-control form-control-lg', 'placeholder'=>'Nhập mật khẩu')); ?>
						<?php echo $form->error($model,'password', array('class'=>'text-danger small')); ?>
						<div class="alert alert-info mt-2 small">
							<i class="bi bi-info-circle"></i> Gợi ý: Bạn có thể đăng nhập với <kbd>demo</kbd>/<kbd>demo</kbd> hoặc <kbd>admin</kbd>/<kbd>admin</kbd>
						</div>
					</div>

					<div class="mb-4">
						<div class="form-check">
							<?php echo $form->checkBox($model,'rememberMe', array('class'=>'form-check-input', 'id'=>'rememberMe')); ?>
							<?php echo $form->label($model,'rememberMe', array('class'=>'form-check-label'), array('for'=>'rememberMe')); ?>
							<?php echo $form->error($model,'rememberMe', array('class'=>'text-danger small')); ?>
						</div>
					</div>

					<div class="d-grid">
						<?php echo CHtml::submitButton('Đăng nhập', array('class'=>'btn btn-primary btn-lg')); ?>
					</div>

				<?php $this->endWidget(); ?>
			</div>
		</div>
	</div>
</div>
