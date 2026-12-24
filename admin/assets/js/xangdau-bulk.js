(function() {
	function items(formId) {
		return Array.prototype.slice.call(document.querySelectorAll('.xd-bulk-item[form="' + formId + '"]'));
	}
	var selectedExport = document.getElementById('xd-export-selected');
	function syncSelectedExport() {
		if (!selectedExport) return;
		var selected = items('xd-loc-bulk-form').filter(function(cb) { return cb.checked; });
		selectedExport.hidden = selected.length === 0;
		selectedExport.querySelector('[data-xd-selected-count]').textContent = selected.length;
		if (!selected.length) {
			selectedExport.removeAttribute('href');
			return;
		}
		var url = new URL(selectedExport.getAttribute('data-export-url'), window.location.href);
		selected.forEach(function(cb) { url.searchParams.append('gv_keys[]', cb.value); });
		selectedExport.href = url.toString();
	}
	document.querySelectorAll('.xd-bulk-all').forEach(function(all) {
		var formId = all.getAttribute('data-form');
		all.addEventListener('change', function() {
			items(formId).forEach(function(cb) { cb.checked = all.checked; });
			syncSelectedExport();
		});
		items(formId).forEach(function(cb) {
			cb.addEventListener('change', function() {
				var list = items(formId);
				all.checked = list.length > 0 && list.every(function(x) { return x.checked; });
				syncSelectedExport();
			});
		});
	});
	if (selectedExport) {
		selectedExport.addEventListener('click', function(e) {
			if (!items('xd-loc-bulk-form').some(function(cb) { return cb.checked; })) {
				e.preventDefault();
				alert('Chọn ít nhất một giáo viên để xuất tổng hợp.');
			}
		});
		syncSelectedExport();
	}
	document.querySelectorAll('.xd-bulk-delete').forEach(function(btn) {
		btn.addEventListener('click', function(e) {
			var formId = btn.getAttribute('form');
			var n = items(formId).filter(function(cb) { return cb.checked; }).length;
			if (n === 0) {
				e.preventDefault();
				alert('Chưa chọn ' + btn.getAttribute('data-label') + ' nào.');
				return;
			}
			var msg = 'Xóa ' + n + ' ' + btn.getAttribute('data-label') + ' đã chọn?';
			if (btn.getAttribute('data-note')) msg += '\n\n' + btn.getAttribute('data-note');
			if (!confirm(msg)) e.preventDefault();
		});
	});
})();
