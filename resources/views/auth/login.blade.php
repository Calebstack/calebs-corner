<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @include('partials.head')
    @if (config('app.public_noindex', true))
        <meta name="robots" content="noindex,nofollow">
    @endif
    <title>Login — Caleb's Corner</title>
</head>
<body>
<main class="login-page">
    <aside class="login-visual">
        <div class="orb o1"></div><div class="orb o2"></div><div class="orb o3"></div><div class="grid-lines"></div>

        <a class="co-brand" href="{{ route('public.home') }}" style="color:var(--co-cream)">
            @include('partials.logo', ['size' => 44])
            <span class="co-brand-text"><span class="co-brand-name" data-text="Caleb's Corner">Caleb's Corner</span><small style="color:rgba(251,248,242,.55)">Staff entrance</small></span>
        </a>

        <div>
            <h2>The back office is <em>this way.</em></h2>
            <div class="pass-wrap" aria-hidden="true">
                <div class="pass back"><div class="main"><span class="label">Admit one</span><span class="who">Not<br>you?</span></div><div class="stub"><i class="bi bi-emoji-sunglasses fs-2"></i></div></div>
                <div class="pass front">
                    <div class="main">
                        <span class="label">Caleb's Corner &middot; VIP</span>
                        <span class="who">Owner<br>access only</span>
                        <span class="label">No. 0001 / 0001</span>
                    </div>
                    <div class="stub"><div class="barcode"></div></div>
                </div>
            </div>
        </div>

        <p class="mb-0" style="color:rgba(251,248,242,.6);max-width:36ch">One seat, one owner, zero sign-ups. If you're not Caleb, the bouncer will have a word.</p>
    </aside>

    <section class="login-panel">
        <div class="w-100" style="max-width:440px">
            <a class="back-link mb-3" href="{{ route('public.home') }}"><i class="bi bi-arrow-left"></i> Back to the front door</a>

            <div class="login-card {{ $errors->any() ? 'has-error' : '' }}">
                <div class="login-head">
                    @include('partials.logo', ['size' => 56])
                    <h1>Welcome back, boss.</h1>
                    <p class="text-muted-cc mb-0">VIP access only. Prove it's you.</p>
                </div>

                @if ($errors->any())
                    <div class="bouncer" role="alert">
                        <span class="ico"><i class="bi bi-person-fill-slash"></i></span>
                        <div>
                            <strong>Hold up, you're not the owner.</strong>
                            <p>Those details don't match the one person allowed in here. Nice try though!</p>
                            @foreach ($errors->all() as $error)
                                <span class="raw">{{ $error }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="email">Email</label>
                        <div class="field">
                            <i class="bi bi-envelope lead-ico"></i>
                            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@yourcorner.com">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold" for="password">Password</label>
                        <div class="field">
                            <i class="bi bi-key lead-ico"></i>
                            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                            <button class="toggle-pw" type="button" data-toggle-pw="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button class="btn-login" type="submit">Let me in <i class="bi bi-arrow-right"></i></button>
                </form>
            </div>
        </div>
    </section>
</main>
</body>
</html>
