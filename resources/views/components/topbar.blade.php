<header>
    <button class="quiet lg:hidden" aria-label="Buka menu" aria-haspopup="dialog" onclick="drawer.showModal()"><x-icon name="menu" /></button>
    <strong class="lg:hidden">E-Surat</strong>
    <div class="hidden lg:flex items-center gap-3 text-slate-600">
        <a href="{{ route('dashboard') }}">E-Surat</a> / <span id="breadcrumb"></span>
    </div>
    <details class="account">
        <summary aria-label="Menu akun">
            <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
            <span class="hidden sm:block">{{ auth()->user()->name }}<small>{{ ucfirst(auth()->user()->role->value) }}</small></span>
            <x-icon name="chevron-down" />
        </summary>
        <div class="panel">
            <a href="{{ route('profile.edit') }}"><x-icon name="user-round" />Profil Saya</a>
            <a href="{{ route('password.edit') }}"><x-icon name="key-round" />Ubah Kata Sandi</a>
            <x-logout />
        </div>
    </details>
</header>
