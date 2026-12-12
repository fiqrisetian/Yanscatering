<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://googleapis.com">
    <link rel="preconnect" href="https://gstatic.com" crossorigin>
    <link href="https://googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at top right, #fff7ed 0%, #f5f5f4 45%, #e7e5e4 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            margin: 0;
            color: #1c1917;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid rgba(231, 229, 228, 0.9);
            box-shadow: 0 20px 40px -15px rgba(28, 25, 23, 0.08), 0 4px 12px -2px rgba(28, 25, 23, 0.04);
            padding: 2.5rem 2.25rem;
            position: relative;
            overflow: hidden;
        }
        .login-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #ea580c, #f97316, #fb923c);
        }
        .logo-wrapper {
            width: 76px;
            height: 76px;
            margin: 0 auto 1rem;
            padding: 4px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #ffedd5, #fed7aa);
            box-shadow: 0 8px 16px -4px rgba(234, 88, 12, 0.18);
        }
        .logo-wrapper img {
            width: 100%;
            height: 100%;
            border-radius: 9999px;
            object-fit: cover;
            background: #fff;
            display: block;
        }
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            color: #a8a29e;
            pointer-events: none;
            display: flex;
        }
        .custom-input {
            width: 100%;
            padding: 0.72rem 2.6rem 0.72rem 2.6rem;
            font-size: 0.875rem;
            color: #1c1917;
            background-color: #fafaf9;
            border: 1.5px solid #e7e5e4;
            border-radius: 12px;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }
        .custom-input:focus {
            outline: none;
            background-color: #ffffff;
            border-color: #ea580c;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.12);
        }
        .custom-input:focus + .input-icon,
        .input-group:focus-within .input-icon {
            color: #ea580c;
        }
        .toggle-pw {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #78716c;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
        }
        .toggle-pw:hover {
            color: #1c1917;
        }
        .btn-submit {
            width: 100%;
            padding: 0.8rem 1rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #ffffff;
            background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 10px 20px -6px rgba(234, 88, 12, 0.45);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            margin-top: 0.5rem;
        }
        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 24px -6px rgba(234, 88, 12, 0.55);
        }
        .btn-submit:active {
            transform: translateY(0);
        }
    </style>
</head>
<body class="antialiased">

    <form method="POST" action="{{ route('login') }}" class="login-card">
        @csrf

        <!-- Header -->
        <div style="text-align: center; margin-bottom: 1.75rem;">
            <div class="logo-wrapper">
                <img src="{{ asset('images/logo.webp') }}" alt="Logo {{ config('app.name') }}">
            </div>
            <div class="font-bold text-stone-900 leading-tight">{{ config('app.name', 'Yans Catering') }}</div>
            
            

            <h1 style="margin: 0.65rem 0 0.25rem; font-size: 1.5rem; font-weight: 700; color: #1c1917; letter-spacing: -0.02em;">
                Masuk Admin
            </h1>
            <p style="margin: 0; font-size: 0.825rem; color: #78716c;">
                Silakan masuk dengan akun Admin atau login Divisi
            </p>
        </div>

        <!-- Email / ID Admin -->
        <div style="margin-bottom: 1.15rem;">
            <label for="email" style="display: block; font-size: 0.825rem; font-weight: 600; color: #44403c; margin-bottom: 0.45rem;">
                Email / ID Admin
            </label>
            <div class="input-group">
                <span class="input-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                </span>
                <input id="email" 
                       name="email" 
                       type="text" 
                       autocomplete="username" 
                       value="{{ old('email') }}" 
                       required 
                       autofocus
                       placeholder="Masukan Email"
                       class="custom-input">
            </div>
            @error('email') 
                <p style="font-size: 0.75rem; color: #dc2626; margin: 0.35rem 0 0;">{{ $message }}</p> 
            @enderror
        </div>

        <!-- Password -->
        <div style="margin-bottom: 1.15rem;">
            <label for="password" style="display: block; font-size: 0.825rem; font-weight: 600; color: #44403c; margin-bottom: 0.45rem;">
                Password
            </label>
            <div class="input-group">
                <span class="input-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <input id="password" 
                       name="password" 
                       type="password" 
                       autocomplete="current-password"
                       required
                       placeholder="Masukkan password"
                       class="custom-input">
                <button type="button" class="toggle-pw" onclick="togglePassword()" aria-label="Tampilkan password">
                    <svg id="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            @error('password') 
                <p style="font-size: 0.75rem; color: #dc2626; margin: 0.35rem 0 0;">{{ $message }}</p> 
            @enderror
        </div>

        <!-- Ingat Saya -->
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.825rem; color: #57534e; cursor: pointer; user-select: none;">
                <input type="checkbox" name="remember" style="width: 16px; height: 16px; accent-color: #ea580c; border-radius: 4px; cursor: pointer;"> 
                <span>Ingat saya</span>
            </label>
        </div>

        <!-- Tombol Masuk -->
        <button type="submit" class="btn-submit">
            Masuk ke Dashboard
        </button>
        <div style="text-align: center; margin-top: 1rem;">
            <a href="{{ route('auth.redirect') }}" style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: #ea580c; text-decoration: none; transition: color 0.2s ease;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.35 11.1c-.15-.7-.6-1.3-1.25-1.7l-8.1-5.9c-.75-.55-1.75-.55-2.5 0l-8.1 5.9c-.65.4-1.1 1-1.25 1.7-.15.7-.05 1.45.3 2.05l8.1 12c.35.55 1 .9 1.7.9s1.35-.35 1.7-.9l8.1-12c.35-.6.45-1.35.3-2.05z"/></svg>
                Masuk dengan Google
            </a>
        <!-- Footer Kecil -->
        <p style="text-align: center; font-size: 0.75rem; color: #a8a29e; margin: 1.5rem 0 0;">
            &copy; {{ date('Y') }} {{ config('app.name') }}. Admin Portal.
        </p>
    </form>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerHTML = '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>';
            } else {
                input.type = 'password';
                icon.innerHTML = '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>';
            }
        }
    </script>
</body>
</html>
