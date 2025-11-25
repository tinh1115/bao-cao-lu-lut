<?php
/* @var $this ReportController */
/* @var $model Report */
/* @var $form CActiveForm */
?>

<div class="card">
	<div class="card-body">
		<?php $form = $this->beginWidget('CActiveForm', array(
			'id' => 'report-form',
			'enableAjaxValidation' => false,
			'htmlOptions' => array('enctype' => 'multipart/form-data'),
		)); ?>

		<?php if ($model->hasErrors()): ?>
		<div class="alert alert-danger alert-dismissible fade show" role="alert">
			<i class="bi bi-exclamation-triangle-fill"></i> <strong>Vui lòng sửa các lỗi sau:</strong>
			<?php echo $form->errorSummary($model); ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
		<?php endif; ?>

		<div class="mb-3">
			<?php echo $form->labelEx($model, 'title', array('class' => 'form-label fw-bold')); ?>
			<?php echo $form->textField($model, 'title', array('class' => 'form-control', 'placeholder' => 'VD: Lũ lụt nghiêm trọng trên đường Nguyễn Văn Linh')); ?>
			<?php echo $form->error($model, 'title', array('class' => 'text-danger small')); ?>
		</div>

		<div class="mb-3">
			<label class="form-label fw-bold">Loại báo cáo <span class="text-danger">*</span></label>
			<?php echo $form->dropDownList($model, 'category', Report::getCategoryOptions(), array('class' => 'form-select')); ?>
			<?php echo $form->error($model, 'category', array('class' => 'text-danger small')); ?>
		</div>

		<div class="mb-3">
			<label class="form-label fw-bold">Mô tả chi tiết <span class="text-danger">*</span></label>
			<?php echo $form->textArea($model, 'description', array('rows' => 6, 'class' => 'form-control', 'placeholder' => 'Mô tả chi tiết về thiệt hại do lũ lụt...')); ?>
			<?php echo $form->error($model, 'description', array('class' => 'text-danger small')); ?>
		</div>

		<div class="mb-3">
			<label class="form-label fw-bold">Địa chỉ <span class="text-danger">*</span></label>
			<?php echo $form->textField($model, 'address', array('class' => 'form-control', 'placeholder' => 'Địa chỉ đầy đủ của khu vực bị ảnh hưởng')); ?>
			<?php echo $form->error($model, 'address', array('class' => 'text-danger small')); ?>
		</div>

		<div class="mb-3">
			<label class="form-label fw-bold"><i class="bi bi-geo-alt-fill"></i> Vị trí</label>
			<div class="mb-2">
				<button type="button" class="btn btn-sm btn-outline-primary" onclick="useCurrentLocation()">
					<i class="bi bi-crosshair"></i> Sử dụng vị trí hiện tại
				</button>
				<button type="button" class="btn btn-sm btn-outline-info" onclick="toggleMapPicker()">
					<i class="bi bi-map"></i> <span id="mapToggleText">Hiển thị bản đồ</span>
				</button>
			</div>
			
			<!-- Map Container (initially hidden) -->
			<div id="mapPickerContainer" style="display: none;" class="mb-3">
				<div id="mapPicker" style="height: 400px; width: 100%; border-radius: 8px; border: 2px solid #dee2e6;"></div>
				<small class="text-muted d-block mt-2">
					<i class="bi bi-info-circle"></i> Nhấp vào bản đồ để chọn vị trí chính xác
				</small>
			</div>
			
			<div class="row">
				<div class="col-md-6">
					<label class="form-label fw-bold">Vĩ độ</label>
					<?php echo $form->textField($model, 'latitude', array('class' => 'form-control', 'placeholder' => 'VD: 21.0285', 'id' => 'latitude')); ?>
					<?php echo $form->error($model, 'latitude', array('class' => 'text-danger small')); ?>
				</div>
				<div class="col-md-6">
					<label class="form-label fw-bold">Kinh độ</label>
					<?php echo $form->textField($model, 'longitude', array('class' => 'form-control', 'placeholder' => 'VD: 105.8542', 'id' => 'longitude')); ?>
					<?php echo $form->error($model, 'longitude', array('class' => 'text-danger small')); ?>
				</div>
			</div>
		</div>

		<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBFw0Qbyq9zTFTd-tUY6dZWTgaQzuU17R8"></script>
		<script>
			let map;
			let marker;
			let mapInitialized = false;

			function initMap() {
				const lat = parseFloat(document.getElementById('latitude').value) || 21.0285;
				const lng = parseFloat(document.getElementById('longitude').value) || 105.8542;
				const center = { lat: lat, lng: lng };

				map = new google.maps.Map(document.getElementById('mapPicker'), {
					zoom: 13,
					center: center,
					mapTypeControl: true,
					streetViewControl: false,
				});

				marker = new google.maps.Marker({
					position: center,
					map: map,
					draggable: true,
					title: 'Kéo để chọn vị trí'
				});

				// Click on map to set location
				map.addListener('click', function(e) {
					updateLocation(e.latLng.lat(), e.latLng.lng());
				});

				// Drag marker to set location
				marker.addListener('dragend', function(e) {
					updateLocation(e.latLng.lat(), e.latLng.lng());
				});

				mapInitialized = true;
			}

			function updateLocation(lat, lng) {
				document.getElementById('latitude').value = lat.toFixed(6);
				document.getElementById('longitude').value = lng.toFixed(6);
				marker.setPosition({ lat: lat, lng: lng });
			}

			function toggleMapPicker() {
				const container = document.getElementById('mapPickerContainer');
				const toggleText = document.getElementById('mapToggleText');
				
				if (container.style.display === 'none') {
					container.style.display = 'block';
					toggleText.textContent = 'Ẩn bản đồ';
					
					if (!mapInitialized) {
						initMap();
					} else {
						// Update map center if coordinates changed
						const lat = parseFloat(document.getElementById('latitude').value) || 21.0285;
						const lng = parseFloat(document.getElementById('longitude').value) || 105.8542;
						map.setCenter({ lat: lat, lng: lng });
						marker.setPosition({ lat: lat, lng: lng });
					}
				} else {
					container.style.display = 'none';
					toggleText.textContent = 'Hiển thị bản đồ';
				}
			}

			function useCurrentLocation() {
				if (navigator.geolocation) {
					navigator.geolocation.getCurrentPosition(function(position) {
						const lat = position.coords.latitude;
						const lng = position.coords.longitude;
						updateLocation(lat, lng);
						
						if (mapInitialized) {
							map.setCenter({ lat: lat, lng: lng });
						}
						
						alert('Đã lấy vị trí hiện tại: ' + lat.toFixed(6) + ', ' + lng.toFixed(6));
					}, function(error) {
						alert('Không thể lấy vị trí hiện tại. Vui lòng cho phép truy cập vị trí.');
					});
				} else {
					alert('Trình duyệt không hỗ trợ định vị.');
				}
			}

			// Update marker when coordinates are manually entered
			document.getElementById('latitude').addEventListener('change', function() {
				if (mapInitialized) {
					const lat = parseFloat(this.value);
					const lng = parseFloat(document.getElementById('longitude').value);
					if (!isNaN(lat) && !isNaN(lng)) {
						map.setCenter({ lat: lat, lng: lng });
						marker.setPosition({ lat: lat, lng: lng });
					}
				}
			});

			document.getElementById('longitude').addEventListener('change', function() {
				if (mapInitialized) {
					const lat = parseFloat(document.getElementById('latitude').value);
					const lng = parseFloat(this.value);
					if (!isNaN(lat) && !isNaN(lng)) {
						map.setCenter({ lat: lat, lng: lng });
						marker.setPosition({ lat: lat, lng: lng });
					}
				}
			});
		</script>

		<?php if (Yii::app()->user->getState('role') === 'inspector' || Yii::app()->user->getState('role') === 'admin'): ?>
		<div class="mb-3">
			<label class="form-label fw-bold">Trạng thái</label>
			<?php 
			$statusOpts = array('submitted' => 'Đã gửi', 'verified' => 'Đã xác minh', 'archived' => 'Đã lưu trữ');
			echo $form->dropDownList($model, 'status', $statusOpts, array('class' => 'form-select')); 
			?>
			<?php echo $form->error($model, 'status', array('class' => 'text-danger small')); ?>
		</div>
		<?php endif; ?>

		<div class="mb-4">
			<div class="form-check">
				<?php echo $form->checkBox($model, 'is_public', array('class' => 'form-check-input', 'id' => 'is_public')); ?>
				<label class="form-check-label fw-bold" for="is_public">
					Công khai báo cáo này
				</label>
			</div>
			<small class="text-muted ms-4">
				<i class="bi bi-info-circle"></i> Báo cáo công khai có thể được xem bởi mọi người, bao gồm cả qua API
			</small>
		<?php echo $form->error($model, 'is_public', array('class' => 'text-danger small')); ?>
	</div>

	<div class="d-flex gap-2 pt-3 border-top">
			<button type="submit" class="btn btn-success btn-lg">
				<i class="bi bi-check-circle-fill"></i> <?php echo $model->isNewRecord ? 'Gửi báo cáo' : 'Lưu thay đổi'; ?>
			</button>
			<a href="<?php echo $this->createUrl('list'); ?>" class="btn btn-secondary btn-lg">
				<i class="bi bi-x-circle"></i> Hủy bỏ
			</a>
		</div>

		<?php $this->endWidget(); ?>
	</div>
</div>
