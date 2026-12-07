{{-- Días restantes de una renovación abierta. --}}
@if($renewal->isOpen())
	@if($renewal->days_left < 0)
		<span class="badge badge-danger">Vencida hace {{ abs($renewal->days_left) }} d</span>
	@elseif($renewal->days_left === 0)
		<span class="badge badge-danger">Vence hoy</span>
	@elseif($renewal->days_left <= 15)
		<span class="badge badge-warning">En {{ $renewal->days_left }} d</span>
	@else
		<span class="badge badge-light">En {{ $renewal->days_left }} d</span>
	@endif
@endif
