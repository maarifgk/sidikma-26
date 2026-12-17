@php
    $fill = $fill ?? static fn ($text) => $text;
    $defaultNumber = 'Nomor : {{nomor_sk}}';
    $defaultDate = '{{tanggal_penetapan}}';
    $b = $template->builder_data ?: [];
    $h = $b['header'] ?? []; $d = $b['decision'] ?? []; $s = $b['sections'] ?? [];
    $h += ['top_text' => '', 'institution_name' => '', 'address' => '', 'whatsapp' => '', 'email' => '']; $d += ['title' => '', 'number' => '', 'opening' => '']; $s += ['judul_tengah' => '']; $b['signature'] = ($b['signature'] ?? []) + ['tanggal_penetapan' => '', 'baris_pengurus' => '', 'jabatan' => '', 'nama' => ''];
    $signLocation = trim((string) ($b['signature']['ditetapkan_di'] ?? ''));
    if (preg_match('/:\s*(.+)$/', $signLocation, $locMatch)) $signLocation = trim($locMatch[1]);
    if (! filled($signLocation) || str_contains(strtolower($signLocation), 'pada tanggal')) $signLocation = 'Gunungkidul';
    $signDateLabel = rtrim(trim((string) ($b['signature']['label_tanggal'] ?? '')), ' :');
    if (! filled($signDateLabel) || str_contains(strtolower($signDateLabel), 'gunungkidul')) $signDateLabel = 'Pada Tanggal';
    foreach (($signatureOverride ?? []) as $signKey => $signValue) { if (filled($signValue)) $b['signature'][$signKey] = $signValue; }
    $b['copies'] = ($b['copies'] ?? []) + ['title' => '', 'items' => ''];
    $fit = max(0.5, min(1.0, (float) ($fit ?? 1.0)));
    $fonts = $b['fonts'] ?? [];
    $fontTop = round((float) ($h['font_top_text'] ?? 13) * $fit, 1);
    $fontInstitution = round((float) ($h['font_institution_name'] ?? 26) * $fit, 1);
    $fontAddress = round((float) ($h['font_address'] ?? 11) * $fit, 1);
    $fontContact = round((float) ($h['font_contact'] ?? 11) * $fit, 1);
    $fontTitle = round((float) ($d['font_title'] ?? 13) * $fit, 1);
    $fontNumber = round((float) ($d['font_number'] ?? 12) * $fit, 1);
    $fontOpening = round((float) ($d['font_opening'] ?? 11) * $fit, 1);
    $fontSection = round((float) ($fonts['section_title'] ?? 11) * $fit, 1);
    $fontDecision = round((float) ($fonts['judul_tengah'] ?? 11) * $fit, 1);
    $fontBody = round((float) ($fonts['body'] ?? 11) * $fit, 1);
    $fontData = round((float) ($fonts['data_user'] ?? $fontBody) * $fit, 1);
    $fontSignature = round((float) ($fonts['signature'] ?? $fontBody) * $fit, 1);
    $fontCopiesTitle = round((float) ($fonts['copies_title'] ?? $fontBody) * $fit, 1);
    $fontCopies = round((float) ($fonts['copies'] ?? $fontBody) * $fit, 1);
    $paperSize = strtoupper((string) ($template->paper_size ?: 'A4'));
    $paperSize = in_array($paperSize, ['A4', 'F4', 'LEGAL', 'LETTER'], true) ? $paperSize : 'A4';
    $orientation = $template->orientation === 'landscape' ? 'landscape' : 'portrait';
    $paperDimensions = match ($paperSize) {
        'F4' => ['216mm', '330mm'],
        'LEGAL' => ['216mm', '356mm'],
        'LETTER' => ['216mm', '279mm'],
        default => ['210mm', '297mm'],
    };
    if ($orientation === 'landscape') {
        $paperDimensions = [$paperDimensions[1], $paperDimensions[0]];
    }
    $public = \Illuminate\Support\Facades\Storage::disk('public');
    $img = static function ($path) use ($public): ?string { if (is_array($path)) $path = array_values($path)[0] ?? null; if (!$path || str_contains($path, '/')) { $full = $path; } else { $full = null; } if (!$full || !$public->exists($full)) return null; $mime = mime_content_type($public->path($full)) ?: 'image/png'; return 'data:'.$mime.';base64,'.base64_encode($public->get($full)); };
    $logo = $h['logo_path'] ?? null; if ($logo && !str_contains((string)$logo, '/')) $logo = 'foundation-sk/logos/'.$logo;
    $stamp = $b['signature']['stamp_path'] ?? null; if ($stamp && !str_contains((string)$stamp, '/')) $stamp = 'foundation-sk/signature-stamps/'.$stamp;
    $contactLogo = static function ($path) use ($img): ?string {
        if (is_array($path)) $path = array_values($path)[0] ?? null;
        if ($path && !str_contains((string) $path, '/')) $path = 'foundation-sk/contact-logos/'.$path;
        return $img($path);
    };
    $logoUrl = $img($logo); $stampUrl = $img($stamp);
    $whatsappLogoUrl = $contactLogo($h['whatsapp_logo_path'] ?? null);
    $emailLogoUrl = $contactLogo($h['email_logo_path'] ?? null);
    $parts = static fn ($key) => array_values(array_filter(array_map(fn ($part) => $fill(trim($part)), preg_split('/;[\r\n]*/', (string)($s[$key] ?? '')))));
    $clean = static fn ($text) => preg_replace('/^(Pertama|Kedua|Ketiga)\s*:\s*/i', '', trim((string)$text));
@endphp
<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
@font-face{font-family:'Cambria';font-style:normal;font-weight:400;src:url('{{ storage_path('fonts/Cambria.ttf') }}') format('truetype')}
@font-face{font-family:'Cambria';font-style:normal;font-weight:700;src:url('{{ storage_path('fonts/Cambria-Bold.ttf') }}') format('truetype')}
@page{size:{{ $paperSize }} {{ $orientation }};margin:0}*{box-sizing:border-box}body{margin:0;background:#fff;color:#111;font-family:Cambria,Georgia,serif;font-size:{{ $fontBody }}pt;line-height:.9}.page{width:auto;min-height:{{ $paperDimensions[1] }};padding:8mm 16mm 8mm;margin:0;overflow:visible;font-family:Cambria,Georgia,serif}.kop{border-bottom:3px solid #16803b;padding-bottom:0;margin-bottom:1mm;position:relative;min-height:28mm;overflow:hidden}.kop-logo{position:absolute;left:0;top:0;width:auto;height:auto;max-width:44mm;max-height:28mm;object-fit:contain}.kop-text{position:absolute;left:44mm;right:0;top:0;width:auto;margin:0;text-align:right;color:#16803b;overflow-wrap:break-word;word-wrap:break-word}.top{font-family:"Bodoni 72",Georgia,serif;font-size:{{ $fontTop }}pt;font-weight:500;line-height:1.15}.inst{font-family:Arial,sans-serif;font-size:{{ $fontInstitution }}pt;font-weight:700;line-height:1.05;margin:1mm 0;overflow-wrap:break-word;word-break:break-word}.addr{font-family:"Bodoni 72",Georgia,serif;font-size:{{ $fontAddress }}pt;font-weight:500;overflow-wrap:break-word;word-break:break-word}.contact{font-family:Arial,sans-serif;font-size:{{ $fontContact }}pt;line-height:1.25;overflow-wrap:break-word;word-break:break-word}.contact div{text-align:right}.contact img{width:3mm;height:3mm;object-fit:contain;vertical-align:middle;margin-left:1mm}.title{font-family:Cambria,Georgia,serif;text-align:center;font-weight:700;text-decoration:underline;font-size:{{ $fontTitle }}pt;letter-spacing:-0.2px;margin:0}.title strong,.decision strong{font-weight:700}.number,.opening,.row,.decision,.data,.signature,.copies{font-family:Cambria,Georgia,serif}.number{text-align:center;font-size:{{ $fontNumber }}pt;margin:1mm 0 3mm}.opening{font-size:{{ $fontOpening }}pt;margin:0 0 3mm}.row{display:table;width:100%;table-layout:fixed;margin:1.2mm 0;font-size:{{ $fontSection }}pt}.row>div{display:table-cell;vertical-align:top;overflow-wrap:break-word;word-wrap:break-word;word-break:break-word}.label{width:15%;}.colon{width:2%;text-align:center}.value{width:83%;text-align:justify}.decision{text-align:center;font-weight:700;font-size:{{ $fontDecision }}pt;margin:2mm 0 1mm}.data{display:table;width:100%;table-layout:fixed;margin:.6mm 0;font-size:{{ $fontData }}pt}.data .num{display:table-cell;width:6%}.data .key{display:table-cell;width:25%;overflow-wrap:break-word;word-break:break-word}.data .sep{display:table-cell;width:3%;text-align:center}.data .val{display:table-cell;width:66%;overflow-wrap:break-word;word-break:break-word}.signature{position:relative;width:48%;margin:7mm 0 0 auto;line-height:1.25;font-size:{{ $fontSignature }}pt}.signature .line{display:table;width:100%;table-layout:fixed}.signature .line span{display:table-cell;overflow-wrap:break-word;word-break:break-word}.signature .line span:first-child{width:43%}.signature .line b{width:8%;text-align:center}.signature .line span:last-child{width:49%}.stamp{position:absolute;left:-25mm;top:12mm;width:30mm;height:28mm;object-fit:contain}.signname{font-weight:700;white-space:nowrap;margin-top:9mm}.copies{margin-top:7mm;font-size:{{ $fontCopies }}pt}.copies>div:first-child{font-size:{{ $fontCopiesTitle }}pt}.copies ol{margin:1mm 0;padding-left:7mm}
</style><style>.page{min-height:0!important}.mengingat-row{margin:0!important}.mengingat-value{display:block!important;width:auto!important;padding:0!important;text-indent:0!important}.mengingat-line{display:table;width:100%;table-layout:auto;border-collapse:collapse}.mengingat-line-number{display:table-cell;width:4mm;vertical-align:top;white-space:nowrap}.mengingat-line-text{display:table-cell;width:auto;vertical-align:top;text-align:justify;text-align-last:left;word-spacing:normal}.data{table-layout:auto}.data .num{width:4mm}.data .key{width:45mm}.data .sep{width:4mm}.data .val{width:auto}.row .label{width:16%}.row .colon{width:3%}.row .value{width:81%}.title,.title strong,.decision,.decision strong{font-family:Cambria,Georgia,serif;font-weight:700!important}.signature{margin-top:3mm!important;line-height:.9!important;page-break-inside:avoid}.signature .signname{margin-top:15mm!important}.copies{margin-top:1mm!important;line-height:.9!important;page-break-inside:avoid}</style>@if($fit < 1)<style>.page{padding-top:{{ round(8 * $fit, 1) }}mm!important;padding-bottom:{{ round(8 * $fit, 1) }}mm!important}.row{margin:{{ round(1.2 * $fit, 2) }}mm 0!important}.opening{margin-bottom:{{ round(3 * $fit, 1) }}mm!important}.number{margin-bottom:{{ round(3 * $fit, 1) }}mm!important}.signature .signname{margin-top:{{ round(15 * $fit, 1) }}mm!important}.signature{margin-top:{{ round(3 * $fit, 1) }}mm!important}</style>@endif</head><body><main class="page">
<header class="kop">@if($logoUrl)<img class="kop-logo" src="{{ $logoUrl }}">@endif<div class="kop-text"><div class="top">{{ $h['top_text'] ?: 'PENGURUS CABANG NAHDLATUL ULAMA GUNUNGKIDUL' }}</div><div class="inst">{{ $h['institution_name'] ?: 'LEMBAGA PENDIDIKAN MA\'ARIF NU' }}</div><div class="addr">{{ $h['address'] ?: 'Alamat lembaga' }}</div><div class="contact">@if($h['whatsapp'])<div>{{ $h['whatsapp'] }} @if($whatsappLogoUrl)<img src="{{ $whatsappLogoUrl }}" alt="WhatsApp">@endif</div>@endif @if($h['email'])<div>{{ $h['email'] }} @if($emailLogoUrl)<img src="{{ $emailLogoUrl }}" alt="Email">@endif</div>@endif</div></div></header>
<div class="title"><strong>{{ $d['title'] ?: 'SURAT KEPUTUSAN' }}</strong></div><div class="number">{{ $fill($d['number'] ?: $defaultNumber) }}</div><p class="opening">{{ $fill($d['opening'] ?: 'Dengan ini menetapkan keputusan sebagai berikut:') }}</p>
@foreach(['menimbang'=>'Menimbang','mengingat'=>'Mengingat','memperhatikan'=>'Memperhatikan'] as $key=>$label) @foreach($parts($key) as $i=>$part)<div class="row {{ $key==='mengingat' ? 'mengingat-row' : '' }}"><div class="label">{{ $i===0 ? $label : '' }}</div><div class="colon">{{ $key==='mengingat' ? ($i===0 ? ':' : '') : ':' }}</div><div class="value {{ $key==='mengingat' ? 'mengingat-value' : '' }}">@if($key==='mengingat')<table class="mengingat-line"><tr><td class="mengingat-line-number">{{ $i+1 }}.</td><td class="mengingat-line-text">{{ $clean($part) }}</td></tr></table>@else{{ $clean($part) }}@endif</div></div>@endforeach @endforeach
<div class="decision"><strong>{{ $s['judul_tengah'] ?: 'MEMUTUSKAN' }}</strong></div><div class="row"><div class="label">Menetapkan</div><div class="colon">:</div><div class="value"></div></div>
@foreach($parts('menetapkan') as $i=>$part) @php $p=$clean($part); $heading=['Pertama','Kedua','Ketiga'][$i] ?? ($i+1).'.'; @endphp<div class="row"><div class="label">{{ $heading }}</div><div class="colon">:</div><div class="value">@if($i===0)<div>Guru tersebut di bawah ini:</div>@foreach(preg_split('/\r?\n/', $p) as $line) @if(trim($line)!=='' && strcasecmp(trim($line), 'Guru tersebut di bawah ini:') !== 0) @php preg_match('/^\s*(\d+)\.\s*(.*?)\s*:\s*(.*)$/',trim($line),$m); @endphp @if($m)<div class="data"><span class="num">{{ $m[1] }}.</span><span class="key">{{ $m[2] }}</span><span class="sep">:</span><span class="val">{{ $m[3] }}</span></div>@else<div>{{ $line }}</div>@endif @endif @endforeach @else{{ $p }}@endif</div></div>@endforeach
<section class="signature"><div class="line"><span>Ditetapkan di</span><b>:</b><span>{{ $signLocation }}</span></div><div class="line"><span>{{ $signDateLabel }}</span><b>:</b><span>{{ $fill($b['signature']['tanggal_penetapan'] ?: $defaultDate) }}</span></div><div>{{ $fill($b['signature']['baris_pengurus'] ?: 'Pengurus LP Ma’arif NU Kab. Gunungkidul') }}</div><div>{{ $b['signature']['jabatan'] ?: 'Ketua,' }}</div>@if($stampUrl)<img class="stamp" src="{{ $stampUrl }}">@endif<div class="signname">{{ $b['signature']['nama'] ?: 'Drs. H. Sangkin, M.Pd.' }}</div></section>
@if(!empty($b['copies']['items']))<section class="copies"><div>{{ $b['copies']['title'] ?: 'Tembusan Yth;' }}</div><ol>@foreach(preg_split('/[;\r\n]+/', $b['copies']['items']) as $copy) @if(trim($copy)!=='')<li>{{ $fill(trim($copy)) }}</li>@endif @endforeach</ol></section>@endif
</main></body></html>
