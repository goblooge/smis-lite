<?php

class UploadTemplate extends MasterTemplate
{
	public function jsPreload()
	{
?>
		<script type="text/javascript">
			var <?php echo $this->action; ?>;
			$(document).ready(function() {
				$('[data-toggle="popover"]').popover({
					trigger: 'hover',
					'placement': 'top'
				});
				var column = new Array(<?php echo $this->getJSColumn(); ?>);
				<?php echo $this->action; ?> = new TableAction("<?php echo $this->action; ?>", "<?php echo $this->page; ?>", "<?php echo $this->action; ?>", column);
				<?php if ($this->is_wss_enabled) echo $this->action . ".setWSSEnable(true);"; ?>
				<?php if ($this->autoreload) echo $this->action . ".view();"; ?>
				<?php $this->onReady(); ?>
				<?php if ($this->is_truncate) {
					echo $this->action; ?>.tuncate_db = function() {
						var data = this.getRegulerData();
						data['command'] = "tuncate_db";
						$.post(this.getURL(), data, function(res) {
							<?php echo $this->action; ?>.view();
						});
					}

				<?php
				}
				?>
				<?php echo $this->action; ?>.remove_file = function(id) {
					var self = this;
					$.post(this.getURL(), {
						page: "smis-base",
						action: "smis-remove-file",
						id: id
					}, function(res) {
						var json = $.parseJSON(res);
						if (json.status == "1") {
							self.view();
						} else {
							showWarning("Error", json.msg);
						}
					});
				}

				<?php echo $this->action; ?>.download_file = function(id) {
					showLoading();
					var edit_data = this.getEditData(id);
					$.post("", edit_data, function(res) {
						var json = getContent(res);
						dismissLoading();
						if (json && (json.is_secret == "1" || json.is_secret === 1)) {
							window.location.href = "index.php?fisec=" + encodeURIComponent(id);
							return;
						}
						var filename = json.linkfile;
						download_file(filename);
					});
				}
			});
		</script>

<?php

		$this->getSuperCommandJavascript();
	}
}

?>