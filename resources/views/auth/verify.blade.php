<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Login | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="min-height:100vh;display:flex;align-items:center;justify-content:center;margin:0;padding:1.5rem;background:#f5f5f4;font-family:Arial,sans-serif;color:#1c1917;">
    <main style="width:100%;max-width:420px;background:#fff;border-radius:24px;padding:2.25rem;border:1px solid #e7e5e4;box-shadow:0 20px 40px -15px rgba(28,25,23,.15);box-sizing:border-box;">
        <h1 style="margin:0 0 .5rem;font-size:1.5rem;">Verifikasi Login</h1>
        <p style="margin:0 0 1.25rem;color:#57534e;font-size:.875rem;">
            Masukkan kode 6 digit yang dikirim ke <strong>{{ $email }}</strong>.
        </p>

        @if (session('status'))
            <p style="color:#15803d;font-size:.875rem;">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.verify.store') }}">
            @csrf
            <label for="code" style="display:block;margin-bottom:.45rem;font-size:.825rem;font-weight:600;">Kode Verifikasi</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                   pattern="[0-9]{6}" required autofocus
                   style="width:100%;box-sizing:border-box;padding:.75rem;border:1.5px solid #e7e5e4;border-radius:12px;font-size:1.25rem;letter-spacing:.35em;text-align:center;">
            @error('code')
                <p style="color:#dc2626;font-size:.75rem;">{{ $message }}</p>
            @enderror
            <button type="submit" style="width:100%;margin-top:1rem;padding:.8rem;border:none;border-radius:12px;background:#ea580c;color:#fff;font-weight:600;cursor:pointer;">
                Verifikasi dan Masuk
            </button>
        </form>

        <form method="POST" action="{{ route('login.verify.resend') }}" style="text-align:center;margin-top:1rem;">
            @csrf
            <button type="submit" style="border:none;background:none;color:#ea580c;cursor:pointer;text-decoration:underline;">
                Kirim ulang kode
            </button>
        </form>
    </main>
</body>
</html>
