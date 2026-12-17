{{-- Kerangka bersama modul SK Yayasan: gaya konsisten + navigasi alur kerja. Pakai: @include('filament.foundation-sk.shell', ['current' => 'generate']) --}}
@php
    $skUser = auth()->user();
    $skCanManage = (bool) ($skUser?->isAdminInduk() && $skUser->can('sk-yayasan.manage'));
    $skSteps = array_values(array_filter([
        ['key' => 'dashboard', 'label' => 'Ringkasan', 'hint' => 'Statistik & upload', 'url' => \App\Filament\Admin\Pages\FoundationSkDashboard::getUrl(panel: 'admin', isAbsolute: false), 'show' => true],
        ['key' => 'template', 'label' => 'Template', 'hint' => 'Langkah 1 · Desain SK', 'url' => \App\Filament\Resources\FoundationSkTemplates\FoundationSkTemplateResource::getUrl('index', panel: 'admin', isAbsolute: false), 'show' => true],
        ['key' => 'generate', 'label' => 'Generate', 'hint' => 'Langkah 2 · Nomor, draft, PDF', 'url' => \App\Filament\Admin\Pages\FoundationSkGenerate::getUrl(panel: 'admin', isAbsolute: false), 'show' => $skCanManage],
        ['key' => 'documents', 'label' => 'Dokumen SK', 'hint' => 'Langkah 3 · Hasil & unduh', 'url' => \App\Filament\Resources\FoundationSkDocuments\FoundationSkDocumentResource::getUrl('index', panel: 'admin', isAbsolute: false), 'show' => true],
    ], fn (array $step): bool => $step['show']));
@endphp
<style>
.skx{--skx-bg:#fff;--skx-soft:#f8fafc;--skx-line:#e2e8f0;--skx-text:#0f172a;--skx-muted:#64748b;--skx-accent:#047857;--skx-accent-soft:#ecfdf5;--skx-warn:#b45309;--skx-warn-soft:#fffbeb;--skx-danger:#b91c1c;display:grid;gap:1rem;color:var(--skx-text)}
.dark .skx{--skx-bg:#0f172a;--skx-soft:#111827;--skx-line:#334155;--skx-text:#f8fafc;--skx-muted:#94a3b8;--skx-accent:#34d399;--skx-accent-soft:#052e16;--skx-warn:#fbbf24;--skx-warn-soft:#2a1d05;--skx-danger:#f87171}
.skx *{box-sizing:border-box}
.skx-steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(9.5rem,1fr));gap:.5rem}
.skx-step{display:block;padding:.65rem .85rem;border:1px solid var(--skx-line);border-radius:.8rem;background:var(--skx-bg);text-decoration:none;color:inherit;transition:border-color .15s}
.skx-step:hover{border-color:var(--skx-accent)}
.skx-step strong{display:block;font-size:.84rem}.skx-step span{display:block;margin-top:.1rem;color:var(--skx-muted);font-size:.7rem}
.skx-step.is-current{border-color:var(--skx-accent);background:var(--skx-accent-soft)}.skx-step.is-current strong{color:var(--skx-accent)}
.skx-card{border:1px solid var(--skx-line);border-radius:1rem;background:var(--skx-bg);box-shadow:0 1px 3px rgba(15,23,42,.05)}
.skx-card-head{padding:.95rem 1.2rem;border-bottom:1px solid var(--skx-line)}
.skx-card-head h2,.skx-card-head h3{margin:0;font-size:.95rem;font-weight:700}.skx-card-head p{margin:.2rem 0 0;color:var(--skx-muted);font-size:.78rem}
.skx-card-body{padding:1.2rem}
.skx-hero{padding:1.15rem 1.3rem;border:1px solid var(--skx-line);border-radius:1rem;background:linear-gradient(135deg,var(--skx-accent-soft),var(--skx-bg) 75%)}
.skx-hero h1{margin:0;font-size:1.15rem;font-weight:750;color:var(--skx-accent)}.skx-hero p{margin:.3rem 0 0;color:var(--skx-muted);font-size:.84rem}
.skx-grid{display:grid;gap:1rem}.skx-grid.cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}.skx-grid.cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}.skx-grid.split{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);align-items:start}
.skx-field label{display:block;margin-bottom:.3rem;font-size:.76rem;font-weight:700}.skx-field small{display:block;margin-top:.25rem;color:var(--skx-muted);font-size:.7rem}
.skx-field input[type=text],.skx-field input[type=number],.skx-field input[type=date],.skx-field select,.skx-field input[type=file]{width:100%;min-height:2.5rem;border:1px solid var(--skx-line);border-radius:.6rem;background:var(--skx-bg);color:var(--skx-text);padding:.45rem .65rem;font-size:.84rem}
.skx-error{margin-top:.25rem;color:var(--skx-danger);font-size:.74rem}
.skx-stat span{color:var(--skx-muted);font-size:.74rem}.skx-stat strong{display:block;margin-top:.15rem;font-size:1.55rem;color:var(--skx-accent)}
.skx-summary dl{display:grid;grid-template-columns:1fr auto;gap:.5rem .75rem;margin:0;font-size:.82rem}.skx-summary dt{color:var(--skx-muted)}.skx-summary dd{margin:0;font-weight:700;text-align:right}
.skx-note{padding:.7rem .85rem;border-radius:.7rem;font-size:.78rem;border:1px solid var(--skx-line);background:var(--skx-soft)}
.skx-note.warn{border-color:var(--skx-warn);background:var(--skx-warn-soft);color:var(--skx-warn)}.skx-note.ok{border-color:var(--skx-accent);background:var(--skx-accent-soft);color:var(--skx-accent)}
.skx-table-wrap{overflow-x:auto}.skx-table{width:100%;border-collapse:collapse}.skx-table th{padding:.65rem 1rem;background:var(--skx-soft);color:var(--skx-muted);font-size:.68rem;text-align:left;text-transform:uppercase;white-space:nowrap}.skx-table td{padding:.65rem 1rem;border-top:1px solid var(--skx-line);font-size:.8rem}
.skx-link{color:var(--skx-accent);font-weight:700;text-decoration:none}.skx-link:hover{text-decoration:underline}
.skx-empty{padding:1.4rem;text-align:center;color:var(--skx-muted);font-size:.82rem}
.skx-grid.cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.skx-step-title{margin:0 0 .6rem;font-size:.86rem;font-weight:700;color:var(--skx-accent)}
.skx-mini{width:100%;min-height:2.1rem;border:1px solid var(--skx-line);border-radius:.5rem;background:var(--skx-bg);color:var(--skx-text);padding:.25rem .5rem;font-size:.8rem}.skx-mini:disabled{opacity:.6;background:var(--skx-soft)}
.skx-badge{display:inline-block;padding:.15rem .55rem;border-radius:999px;background:var(--skx-soft);border:1px solid var(--skx-line);font-size:.7rem;font-weight:700}.skx-badge.ok{background:var(--skx-accent-soft);color:var(--skx-accent);border-color:var(--skx-accent)}.skx-badge.warn{background:var(--skx-warn-soft);color:var(--skx-warn);border-color:var(--skx-warn)}
.skx-actions{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
@media(max-width:900px){.skx-grid.cols-3,.skx-grid.cols-4{grid-template-columns:repeat(2,minmax(0,1fr))}.skx-grid.cols-2,.skx-grid.split{grid-template-columns:1fr}}
</style>
<nav class="skx-steps" aria-label="Alur SK Yayasan">
    @foreach($skSteps as $step)
        <a href="{{ $step['url'] }}" class="skx-step {{ ($current ?? '') === $step['key'] ? 'is-current' : '' }}" @if(($current ?? '') === $step['key']) aria-current="page" @endif><strong>{{ $step['label'] }}</strong><span>{{ $step['hint'] }}</span></a>
    @endforeach
</nav>
