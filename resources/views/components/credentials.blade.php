@php([$username,$password] = decrypt(session()->pull('credentials')))
<dialog id="credentials" aria-labelledby="credential-title" class="space-y-4">
    <h2 id="credential-title">Akses akun</h2>
    <p class="warning">Kata sandi hanya ditampilkan sekali. Sampaikan langsung kepada pemilik akun melalui saluran yang aman.</p>
    @foreach(['Nama pengguna'=>$username,'Kata sandi sementara'=>$password] as $label=>$value)
        <div>
            <label>{{ $label }}<input readonly value="{{ $value }}" autocomplete="off"></label>
            <button class="quiet" data-copy><x-icon name="copy" />Salin {{ strtolower($label) }}</button>
        </div>
    @endforeach
    <small aria-live="polite"></small>
    <button autofocus id="acknowledge">Saya sudah mencatat akses akun</button>
</dialog>
