<button type="button" class="btn btn-sm btn-success m-1 btn-manage" title="GESTIONAR"
	data-url="{{ route('admin.renewals.manage', $renewal) }}"
	data-status="{{ $renewal->status }}"
	data-title="{{ $renewal->client_title }} — {{ $renewal->product_title }}">
	<i class="fa fa-fw fa-comments" aria-hidden="true"></i>
</button>
