<?php /* @var $this Controller */ ?>
<?php $this->beginContent('//layouts/main'); ?>

<div class="row">
	<div class="col-lg-9 col-md-8 mb-4">
		<?php echo $content; ?>
	</div>
	
	<div class="col-lg-3 col-md-4">
		<div class="card">
			<div class="card-header bg-primary text-white">
				<h5 class="mb-0"><i class="bi bi-gear-fill"></i> Thao tác</h5>
			</div>
			<div class="list-group list-group-flush">
				<?php
				if (isset($this->menu) && is_array($this->menu)) {
					foreach($this->menu as $item) {
						if (!isset($item['visible']) || $item['visible']) {
							$icon = isset($item['icon']) ? $item['icon'] : 'bi-circle';
							echo '<a href="' . (is_array($item['url']) ? $this->createUrl($item['url'][0], array_slice($item['url'], 1)) : $item['url']) . '" class="list-group-item list-group-item-action">';
							echo '<i class="bi ' . $icon . '"></i> ' . CHtml::encode($item['label']);
							echo '</a>';
						}
					}
				}
				?>
			</div>
		</div>
	</div>
</div>

<?php $this->endContent(); ?>