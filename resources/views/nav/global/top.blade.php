<nav class="navbar navbar-expand-md navbar-dark bg-dark">
	<div class="container-fluid">
		<a class="navbar-brand" href="#">{{env('APP_NAME')}}</a>
		<button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#main-navbar"
				aria-controls="main-navbar" aria-expanded="false" aria-label="Toggle Navigation">
			<span class="navbar-toggler-icon"></span>
		</button>

		<div class="collapse navbar-collapse" id="main-navbar">
			@unless (Auth::guest())
				<ul class="navbar-nav me-auto">
					<li class="nav-item dropdown">
						<a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"
						   role="button" aria-expanded="false">Projects</a>
						<ul class="dropdown-menu">
							<li><span class="dropdown-header">Most Recent</span></li>
							@foreach(\DB::table('projects')->orderBy('created_at','desc')->take(3)->get() as $project)
								<li><a class="dropdown-item" href="{{ url('/projects/' . $project->id) }}">{{$project->name}}</a></li>
							@endforeach
							<li><hr class="dropdown-divider"></li>
							<li><a class="dropdown-item" href="{{ url('/projects') }}">Projects List</a></li>
							<li><a class="dropdown-item" href="{{ url('/projects/create') }}">Create a Project</a></li>
						</ul>
					</li>
					@if(App\Project::all()->count() > 0)
						<li class="nav-item dropdown">
							<a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"
							   role="button" aria-expanded="false">Issues</a>
							<ul class="dropdown-menu">
								<li><span class="dropdown-header">Most Recent</span></li>
								@foreach(\DB::table('issues')->orderBy('created_at','desc')->take(3)->get() as $issue)
									<li>
										<a class="dropdown-item" href="{{ url('/issues/' . $issue->id) }}">
											{{substr($issue->title, 0, 20)}}..
										</a>
									</li>
								@endforeach
								<li><hr class="dropdown-divider"></li>
								<li><a class="dropdown-item" href="{{ url('/issues') }}">Issues List</a></li>
								<li><a class="dropdown-item" href="{{ url('/issues/create') }}">Create an Issue</a></li>
							</ul>
						</li>
					@endif
				</ul>
			@endunless

			<ul class="navbar-nav ms-auto align-items-md-center">
				@if (Auth::guest())
					<li class="nav-item"><a class="nav-link" href="{{ url('/auth/login') }}">Login</a></li>
					<li class="nav-item"><a class="nav-link" href="{{ url('/auth/register') }}">Register</a></li>
				@else
					<li class="nav-item">@include('nav.global.search')</li>
					<li class="nav-item dropdown">
						<a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"
						   role="button" aria-expanded="false">
							<img width="24" height="24" alt="" src="{{ asset('css/icons/ic_account_circle_grey600_36dp.png') }}" /> {{ Auth::user()->name }}</a>
						<ul class="dropdown-menu dropdown-menu-end">
							<li><a class="dropdown-item" href="{{ url('/auth/logout') }}">Logout</a></li>
						</ul>
					</li>
				@endif
			</ul>
		</div>
	</div>
</nav>
@if($errors->any())
	<div class="row">
		<div class="col-auto ms-auto alert alert-danger alert-dismissible" role="alert">
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
			{{$errors->first()}}
		</div>
	</div>
@endif
