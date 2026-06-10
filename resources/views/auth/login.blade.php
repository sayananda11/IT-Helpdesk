<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Waringin Helpdesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <svg aria-hidden="true" class="icon-sprite">
        <symbol id="icon-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><path d="M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></symbol>
        <symbol id="icon-eye-off" viewBox="0 0 24 24"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18.3 18.3 0 0 1-3.1 4.1M6.6 6.7C3.6 8.7 2 12 2 12s3.5 7 10 7a10.8 10.8 0 0 0 4.1-.8"/></symbol>
    </svg>
    <main class="login-shell">
        <section class="login-panel">
            <div class="login-brand">
                <img src="{{ asset('images/login-brand-logo.png') }}" alt="Waringin Hospitality Hotel Group">
                <h1>Waringin Helpdesk</h1>
                <p>Ticketing IT dan Inventory</p>
            </div>

            <form class="login-form" method="POST" action="{{ route('login.store') }}">
                @csrf

                <div>
                    <label class="form-label" for="email">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="nama@waringin.test"
                        required
                        autofocus
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="password">Password</label>
                    <div class="password-field login-password-field">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Masukkan password"
                            required
                        >
                        <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan password" title="Tampilkan password"><svg class="icon"><use href="#icon-eye"></use></svg></button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button class="btn btn-primary w-100" type="submit">Masuk Dashboard</button>
            </form>

        </section>

    </main>
</body>
</html>
