@extends('layout')
@section('title','Profile')
@section('content')
<div class="max-w-5xl mx-auto">
<header>Account settings<h1>Your profile</h1><p>Keep your personal details and password up to date.</p></header>
<div class="grid lg:grid-cols-[1.35fr_1fr] gap-6 items-start">
<form class="panel space-y-6" action="{{ url('profile') }}" method="post">
@csrf
@method('PATCH')
<div class="flex items-center"><span class="blue rounded-2xl grid place-items-center w-14 h-14 mr-4 font-bold text-xl shrink-0">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
<div><h2>Personal information</h2><p>How you appear in Timefold.</p></div></div>
<label>Full name<input class="field" name="name" placeholder="Your full name" required maxlength="255" value="{{ old('name',auth()->user()->name) }}"></label>
<label>Contact<input type="tel" class="field" name="contact" maxlength="30" placeholder="Optional phone number" value="{{ old('contact',auth()->user()->contact) }}"></label>
<label>Email address<input class="field" type="email" name="email" placeholder="you@example.com" required value="{{ old('email',auth()->user()->email) }}"></label>
<label>Gender<select class="field" name="gender">
<option value="">Prefer not to say</option>
@foreach(['Female','Male','Non-binary','Other'] as $choice)
<option @selected(old('gender',auth()->user()->gender)===$choice)>{{ $choice }}</option>
@endforeach
</select></label>
<button class="btn">Save profile</button>
</form>
<form class="panel space-y-5" action="{{ url('profile/password') }}" method="post">
@csrf
@method('PATCH')
<div class="soft"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></div>
<div><h2>Change password</h2><p>Choose at least 8 characters.</p></div>
@include('password',['name'=>'current_password','label'=>'Current password','current'=>true])
@include('password',['name'=>'password','label'=>'New password'])
@include('password',['name'=>'password_confirmation','label'=>'Confirm new password'])
<button class="soft w-full">Update password</button>
</form>
</div>
</div>
@endsection
