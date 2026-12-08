<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · MediCore</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="{{ asset('css/app.css') }}" rel="stylesheet"></head>
<body><main class="auth-page"><section class="auth-card"><div class="auth-brand"><span class="brand-mark">M</span> MediCore</div><h1 class="auth-heading">Welcome back</h1><p class="auth-note">Sign in to manage your clinic workspace.</p>
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}">@csrf
        <div class="mb-3"><label class="form-label" for="email">Work email</label><input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
        <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required></div>
        <div class="d-flex align-items-center justify-content-between mb-4"><label class="small text-secondary"><input type="checkbox" name="remember" value="1" class="form-check-input me-1"> Remember me</label><a class="small" href="{{ route('password.request') }}">Forgot password?</a></div>
        <button class="btn btn-primary w-100">Sign in</button>
    </form><p class="small text-center text-secondary mt-4 mb-0">Secure access for authorized clinic staff.</p>
</section></main></body></html>
