{!! Form::open(['url' => 'issues/search', 'method' => 'get', 'class' => 'd-flex me-2', 'role' => 'search']) !!}
	{!! Form::text('query', null, ['class' => 'form-control', 'placeholder' => 'Search Issues...', 'aria-label' => 'Search Issues']) !!}
{!! Form::close() !!}
