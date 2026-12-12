<x-mail::message>
# Kode verifikasi login

Masukkan kode berikut untuk menyelesaikan login:

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

Kode berlaku selama 10 menit.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
