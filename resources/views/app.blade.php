<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{{env('APP_NAME')}}</title>
	{{-- Third-party assets: exact versions + Subresource Integrity (DESIGN.md, ADR 0002). --}}
	<link href="https://fonts.googleapis.com/css?family=Roboto:400,300" rel="stylesheet" type="text/css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.9/css/bootstrap.min.css"
		  integrity="sha512-ZuV2yPmu5OcwTgfUHURSM2QYEMPA9UIPpMr/U9gJEdRB+1VcCJaUc/GJrO9WwZVNR3JB7mgzkRtRwor+BcaPAA==" crossorigin="anonymous" referrerpolicy="no-referrer">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.14.2/themes/smoothness/jquery-ui.min.css"
		  integrity="sha512-e5pmzj6hXg+OsCv8lwjDzeCa20n3d10s9+25Q/HjhXGvkinqqYiw5Ap2tAS70+wuRKjRa0E/4Vstw/MlHkycsQ==" crossorigin="anonymous" referrerpolicy="no-referrer">
	<link href="{{ asset('/css/app.css') }}" rel="stylesheet">
</head>
<body>
@include('nav.global.top')

<div class="container-fluid">
	@yield('header')
</div>
<div class="container-fluid">
	@yield('notifications')
</div>
<div class="container-fluid">
	@yield('content')
</div>
<div class="container-fluid">
	@yield('footer')
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.1.0/jquery.min.js"
		integrity="sha512-LAwtVcZXPhBWVFQr9JK27ozsjKIZWJ6Y811gxInOV82L55pvK12upCcTye8dhlVJ5iIllnd4LO0zq9Ue80vxbQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.9/js/bootstrap.bundle.min.js"
		integrity="sha512-e+7khtwPXnlvjbSjbxVllU8uzgqxAQhYZ1II5AyKC8G/IGlMsYo+YaUUea4Dnfv6adjq7+dOMPXFKOPTPfHJAQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.14.2/jquery-ui.min.js"
		integrity="sha512-tNGSWf0jBrMhc+g3/okGfweLw7TYGTxs3GcTK5O+gLptfqNqlkgTp8c7+mpJcJxJvAl/u8FUZtUDm3JcDJmPWQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@yield('js-includes')
<script src="/js/main.js"></script>
@yield('beforebodyend')
</body>
</html>
