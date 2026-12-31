<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title . ' - ' . config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

{{-- URL relativa: con la absoluta, la vista compilada conserva el host de quien la compiló. --}}
{!! WireUi::directives()->scripts(absolute: false) !!}
@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance