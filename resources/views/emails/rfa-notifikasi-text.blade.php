{{ $judul }}
Status: {{ $status }}

Halo {{ $namaPenerima }},

@foreach ($paragraf as $p)
{!! html_entity_decode(strip_tags($p)) !!}

@endforeach
@foreach ($ringkasan as $label => $nilai)
{{ str_pad($label, 16) }}: {!! $nilai !!}
@endforeach
@if ($tabel)

@foreach ($tabel['baris'] as $baris)
- {!! implode(' | ', $baris) !!}
@endforeach
@foreach ($tabel['total'] as $label => $nilai)
{{ $label }}: {{ $nilai }}
@endforeach
@endif

{{ $tombol }}: {{ $tautan }}

--
{{ config('app.name') }}
