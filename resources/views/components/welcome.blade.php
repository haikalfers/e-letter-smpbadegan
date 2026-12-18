@props(['admin'])
<div class="identity welcome">
    <div class="min-w-0">
        <h1>{{ $admin ? 'Dashboard Tata Usaha' : 'Beranda' }}</h1>
        <p class="mt-1 text-emerald-50">Selamat datang, {{ auth()->user()->name }}.</p>
    </div>
    <x-envelope-art />
    @if($admin)
        <a class="button" href="{{ route('requests.index',['status'=>'diajukan']) }}"><x-icon name="inbox" />Tinjau pengajuan</a>
    @else
        <a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" />Ajukan surat</a>
    @endif
</div>
