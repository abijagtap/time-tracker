@extends('layout')
@section('title',$register?'Register':'Login')
@section('content')
<form method="post" class="panel space-y-5">
@csrf
<header>
<div class="eyebrow">{{ $register?'GET STARTED':'WELCOME BACK' }}</div>
<h1>{{ $register?'Create your account':'Sign in to Timefold' }}</h1>
<p>{{ $register?'Keep work and study sessions in one place.':'Your time dashboard is waiting.' }}</p>
</header>
@if($register)<label>Full name<input class="field" name="name" placeholder="Your full name" autocomplete="name" value="{{ old('name') }}" required></label>@endif
<label>Email address<input class="field" type="email" name="email" placeholder="you@example.com" autocomplete="email" value="{{ old('email') }}" required></label>
@include('password',['name'=>'password','label'=>$register?'Password (8+ characters)':'Password','current'=>!$register])
@if($register)
@include('password',['name'=>'password_confirmation','label'=>'Confirm password'])
@else
<label class="flex items-center gap-2 cursor-pointer">
<input class="w-4 h-4 accent-indigo-600" type="checkbox" name="remember" value="1" @checked(old('remember'))>
Remember me on this device
</label>
@endif
<button class="btn w-full">{{ $register?'Create account':'Sign in' }}</button>
<p class="text-center">{{ $register?'Already registered?':'New to Timefold?' }} <a class="font-bold text-indigo-600" href="{{ url($register?'login':'register') }}">{{ $register?'Sign in':'Create an account' }}</a></p>
</form>
@endsection
