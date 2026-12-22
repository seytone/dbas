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
			// El Excel se descarga desde el servidor (una hoja por marca).
			order: [[ 1, @json($order ?? 'asc') ]],
			buttons: [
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
