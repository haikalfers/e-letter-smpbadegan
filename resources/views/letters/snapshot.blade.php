<div class="letterhead" @unless($letterhead) style="text-align:center;border-bottom:2px solid #333;padding-bottom:12px" @endunless>
@if($letterhead)<img alt="Kop surat" src="{{ $letterhead }}" style="display:block;width:100%;height:auto">
@else<strong>{{ $settings['school_name']??config('app.name') }}</strong><br>{{ $settings['school_address']??'' }}@endif
</div><div style="margin:16px 0;line-height:1.35">{!! $body !!}</div>
<div style="margin-left:52%">{{ $values['kota'] }}, {{ $values['tanggal_surat'] }}<br>{{ $values['jabatan_kepsek'] }}<br><br><br><br><strong>{{ $values['nama_kepsek'] }}</strong><br>NIP {{ $values['nip_kepsek'] }}</div>
