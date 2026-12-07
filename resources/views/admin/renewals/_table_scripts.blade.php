<script>
	$(function () {
		let deleteButton = {
			text: 'Eliminar seleccionados',
			url: "{{ route('admin.renewals.mass_destroy') }}",
			className: 'btn-danger',
			action: function (e, dt, node, config)
			{
				var ids = $.map(dt.rows({ selected: true }).nodes(), function (entry) {
					return $(entry).data('entry-id')
				});

				if (ids.length === 0) {
					alert('{{ trans('global.datatables.zero_selected') }}')
					return
				}

				if (confirm('{{ trans('global.areYouSure') }}')) {
					$.ajax({
						headers: { 'x-csrf-token': _token },
						method: 'POST',
						url: config.url,
						data: { ids: ids, _method: 'DELETE' }
					}).done(function () { location.reload() });
				}
			}
		};

		$('.datatable-renewals').DataTable({
			order: [[ 1, 'asc' ]],
			buttons: [
				{
					extend: 'excel',
					className: 'btn-default',
					text: '<i class="fa fa-file-excel-o mr-1"></i> Exportar a Excel',
					exportOptions: { columns: ':visible' }
				},
				{
					extend: 'colvis',
					className: 'btn-default',
					text: 'Visibilidad de columnas'
				},
				deleteButton
			]
		});
	});
</script>
