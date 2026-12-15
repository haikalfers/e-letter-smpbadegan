@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())
    <div role="alert" tabindex="-1" autofocus><strong>Periksa kembali isian Anda.</strong>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
