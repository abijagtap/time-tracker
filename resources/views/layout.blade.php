<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#10172b">
<link rel="manifest" crossorigin="use-credentials" href="{{ url('manifest.json') }}?v=2">
<link rel="icon" type="image/png" href="{{ asset('icons/timefold-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('icons/timefold-192.png') }}">
<script src="{{ url('pwa.js') }}" defer></script>
<title>@yield('title') · Timefold</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="{{ asset('timefold.css') }}?v=3">
<style>
.tf-alert{--tone:#be123c;--wash:#ffe4e9;--line-color:#fecdd6;position:relative;overflow:hidden;display:flex;align-items:center;gap:12px;grid-column:1/-1;margin-bottom:18px;padding:15px 12px 15px 16px;border-radius:18px;border:1px solid var(--line-color);background:linear-gradient(115deg,var(--wash) -80%,white 62%);box-shadow:0 8px 24px #1823450a;color:#475569;font-size:14px;line-height:1.5}
.tf-alert[data-kind=timer]{--tone:#a45a05;--wash:#fff0cc;--line-color:#f6d898}
.tf-alert[role=status]{--tone:#047857;--wash:#d1fae5;--line-color:#adead4}
.tf-alert .symbol{display:grid;place-items:center;flex:none;width:38px;height:38px;border-radius:13px;background:var(--wash);color:var(--tone)}
.tf-alert strong{display:block;color:#172036;font-size:15px;margin-bottom:2px}
.tf-alert .copy{flex:1;min-width:0;overflow-wrap:anywhere}
.tf-alert button{display:grid;place-items:center;flex:none;border-radius:10px;width:34px;height:34px;color:#64748b}
.tf-alert button:hover,.tf-alert button:focus-visible{background:var(--wash);color:var(--tone)}
.tf-alert button svg{width:18px;height:18px}
@media(prefers-reduced-motion:no-preference){
.tf-alert{animation:notice-enter .22s ease-out}
.tf-alert::after{content:"";position:absolute;inset:auto 0 0;height:3px;background:var(--tone);opacity:.7;transform-origin:left;animation:notice-time 5s linear forwards}
@keyframes notice-enter{from{opacity:0;transform:translateY(-5px)}}
@keyframes notice-time{to{transform:scaleX(0)}}
}
@media(max-width:480px){.tf-alert{padding:12px 6px 12px 10px;gap:8px;align-items:flex-start}.tf-alert .symbol{width:32px;height:32px}}
.timer-actions{display:flex;gap:clamp(4px,1vw,10px);align-items:center;min-width:0}
.timer-actions button{padding:10px clamp(4px,1.2vw,16px);font-size:14px;min-height:42px;width:auto;white-space:nowrap}
.timer-actions .btn{margin-left:auto}
#timer-conflict{margin:auto;padding:0;width:min(390px,92vw);background:white;border:0;border-radius:24px;box-shadow:0 24px 90px #0f172a40}
#timer-conflict::backdrop{background:#0f172a80;backdrop-filter:blur(4px)}
#timer-conflict .tf-alert{display:block;text-align:center;margin:0;padding:28px;border-radius:24px}
#timer-conflict .symbol{margin:0 auto 14px;width:52px;height:52px;border-radius:18px}
#timer-conflict strong{font-size:21px;margin-bottom:8px}
#timer-conflict button{width:100%;height:44px;margin-top:22px;background:#4338ca;color:white;font-weight:600}
#timer-conflict button:hover{background:#3730a3}
</style>
</head>
<body>
@php($user = auth()->user())
@section('logo')
<header class="app-heading">
<a href="{{ url('/') }}" class="brand"><span><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg></span>Time<b>fold</b></a>
@auth
<div class="mobile-account">
<a href="{{ url('profile') }}" aria-label="Your profile">{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</a>
<form method="post" action="{{ url('logout') }}">@csrf<button>Logout</button></form>
</div>
@endauth
</header>
@endsection
@auth
<aside>
@yield('logo')
<nav aria-label="Main">
@foreach(['dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','reports'=>'M4 20V9m8 11V4m8 16V12','profile'=>'M3 21a9 9 0 0 1 18 0 M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0'] as $link=>$path)
<a href="{{ url($link) }}" @if(request()->is($link)) aria-current="page" @endif><svg aria-hidden="true"><path d="{{ $path }}"/></svg>{{ ucfirst($link) }}</a>
@if($link === 'dashboard')
<a class="quick-add" href="{{ url('dashboard') }}?add=1" aria-haspopup="dialog"
   @if(request()->is('dashboard')) onclick="event.preventDefault(); document.getElementById('manual').showModal()" @endif>
    <svg aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Add time
</a>
@endif
@endforeach
<form method="post" action="{{ url('logout') }}">@csrf<button><svg><path d="M10 4H4v16h6 M8 12h13m-5-5 5 5-5 5"/></svg>Logout</button></form>
</nav>
@if($navTimer)
<a href="{{ url('dashboard').'#'.$navTimer->category }}" title="Return to timer controls"
   class="flex flex-wrap items-center justify-between gap-2 rounded-2xl px-3 py-3 font-bold {{ $navTimer->paused_at ? 'bg-amber-50 text-amber-900' : 'bg-emerald-50 text-emerald-900' }}">
    <span class="flex items-center gap-2">
        <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
        {{ ucfirst($navTimer->category) }}{{ $navTimer->paused_at ? ' break' : '' }}
    </span>
    <span role="timer" id="nav-clock" class="tabular-nums" data-seconds="{{ $navTimer->paused_at ? max(0, now()->timestamp - $navTimer->paused_at->timestamp) : $navTimer->elapsedSeconds() }}"></span>
</a>
<script>
(() => {
    const clock = document.getElementById('nav-clock');
    const initial = Number(clock.dataset.seconds);
    const loaded = Date.now();
    function tick() {
        const seconds = initial + Math.floor((Date.now() - loaded) / 1000);
        clock.textContent = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
            .map(value => String(value).padStart(2, '0')).join(':');
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endif
<a class="identity blue" href="{{ url('profile') }}"><small>SIGNED IN AS</small><strong class="block truncate">{{ $user->name }}</strong><div class="truncate">{{ $user->email }}</div></a>
</aside>
@else
<section class="intro">
@yield('logo')
<div><p class="eyebrow">STUDY & WORK</p>
<h1>See where your<br>time goes.</h1>
<p>Track focused sessions, take breaks and see how your week adds up.</p></div>
<div class="grid grid-cols-3 gap-3">
@foreach(['Start a timer','Pause for breaks','Review totals'] as $step)
<div class="step"><strong class="block text-2xl text-white mb-2">0{{ $loop->iteration }}</strong>{{ $step }}</div>
@endforeach
</div>
</section>
@endauth
<main class="{{ $user?'workspace':'signin' }}">
<div class="page">
<button hidden type="button" id="install-app" class="soft">Install app</button>
@if($errors->any())<div role="alert" data-kind="{{ $errors->has('timer') ? 'timer' : 'error' }}" class="notice bg-red-50 text-red-800">{{ $errors->first() }}</div>@endif
@if(session('status'))<div role="status" class="notice bg-emerald-50 text-emerald-800">{{ session('status') }}</div>@endif
@yield('content')
</div>
</main>
<template id="notice-content">
    <span class="symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path/></svg></span>
    <div class="copy"><strong></strong><span></span></div>
    <button type="button" aria-label="Dismiss message"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
</template>
<script>
function styleNotice(message) {
    const success = message.getAttribute('role') === 'status';
    const timer = message.dataset.kind === 'timer';
    const content = document.getElementById('notice-content').content.cloneNode(true);
    content.querySelector('.symbol path').setAttribute('d', success ? 'm8 12 3 3 5-6' : timer ? 'M12 7v5l3 2' : 'M12 8v5m0 3h.01');
    content.querySelector('strong').textContent = success ? 'Success' : timer ? 'Timer already active' : 'Please check your entry';
    content.querySelector('.copy span').textContent = message.textContent;
    content.querySelector('button').onclick = () => message.remove();
    message.className = 'tf-alert';
    message.replaceChildren(content);
    if (timer && typeof HTMLDialogElement !== 'undefined') {
        const dialog = document.createElement('dialog');
        dialog.id = 'timer-conflict';
        dialog.setAttribute('aria-labelledby', 'conflict-title');
        dialog.setAttribute('aria-describedby', 'conflict-description');
        message.querySelector('strong').id = 'conflict-title';
        message.querySelector('.copy span').id = 'conflict-description';
        const close = message.querySelector('button');
        close.textContent = 'Got it';
        close.removeAttribute('aria-label');
        close.onclick = () => dialog.close();
        dialog.onclose = () => dialog.remove();
        document.body.append(dialog);
        dialog.append(message);
        dialog.showModal();
        setTimeout(() => dialog.close(), 5000);
    } else {
        setTimeout(() => message.remove(), 5000);
    }
}
document.querySelectorAll('[role="alert"], .notice[role="status"]').forEach(styleNotice);
document.querySelectorAll('[data-reveal]').forEach(button=>{
    const field = button.previousElementSibling;
    button.addEventListener('click',()=>{
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        button.setAttribute('aria-label',(show?'Hide ':'Show ')+field.labels[0].textContent);
        button.querySelector('line').style.display = show?'block':'none';
    });
});
</script>
</body></html>
