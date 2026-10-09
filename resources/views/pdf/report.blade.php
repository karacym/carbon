@php
    $t = fn (string $key, array $replace = []) => __('report.'.$key, $replace, $lang);
    $tr = $lang === 'tr';
    $n = fn ($v, int $d = 2) => $v === null ? '—' : number_format((float) $v, $d, $tr ? ',' : '.', $tr ? '.' : ',');
    $pct = fn ($v, int $d = 1) => $v === null ? '—' : (round((float) $v, $d) < 0 ? '-' : '').($tr ? '%'.$n(abs($v), $d) : $n(abs($v), $d).'%');
    $signed = fn ($v, int $d = 1) => $v === null ? '—' : (round((float) $v, $d) > 0 ? '+' : '').$pct($v, $d);
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale($lang)->translatedFormat('j F Y') : '—';
    $version = str_starts_with((string) $report->version_number, 'v') ? $report->version_number : 'v'.($report->version_number ?: '1.0');
    $change = fn ($cur, $prev) => $prev !== null && $prev > 0 ? ($cur - $prev) / $prev * 100 : null;

    $colors = [1 => '#EA580C', 2 => '#0284C7', 3 => '#7C3AED'];
    $status = $doc['verification']['status'];
    $verified = $status === 'approved';
    $totals = $doc['totals'];
    $total = $doc['total'];
    $previous = $doc['previous'];
    $base = $doc['base'] && $previous && $doc['base']['year'] === $previous['year'] ? null : $doc['base'];

    $start = $report->data_period_start ?? match ($report->report_type) {
        'quarterly' => \Illuminate\Support\Carbon::create($report->year, ((int) ltrim((string) $report->report_period, 'Q') - 1) * 3 + 1, 1),
        'monthly' => \Illuminate\Support\Carbon::create($report->year, (int) $report->report_period, 1),
        default => \Illuminate\Support\Carbon::create($report->year, 1, 1),
    };
    $end = $report->data_period_end ?? match ($report->report_type) {
        'quarterly' => $start->copy()->addMonths(2)->endOfMonth(),
        'monthly' => $start->copy()->endOfMonth(),
        default => \Illuminate\Support\Carbon::create($report->year, 12, 31),
    };
    $periodType = $t('period_type.'.($report->report_type ?: 'annual'));
    $periodRange = $date($start).' – '.$date($end);
    $periodShort = $report->report_type === 'annual' || ! $report->report_type
        ? (string) $report->year
        : $report->year.' '.($report->report_type === 'quarterly' ? $report->report_period : str_pad((string) $report->report_period, 2, '0', STR_PAD_LEFT));

    $orgType = $company->organization_type instanceof \BackedEnum ? $company->organization_type->value : $company->organization_type;
    $largestScope = $total > 0 ? array_search(max($totals), $totals) : null;
    $top = $doc['topSources']->first();
    $q = $doc['quality'];
    $target = $doc['target'];
    $v = $doc['verification'];

    $scopeName = fn (int $s) => $t('inventory.scope_short.'.$s);
    $bar = fn ($share, $color) => '<div class="bar"><div style="width:'.max(0, min(100, round((float) $share, 1))).'%;background:'.$color.'"></div></div>';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
<meta charset="UTF-8">
<title>{{ $t('doc_title') }} · {{ $company->name }} · {{ $periodShort }}</title>
<style>
    @page { margin: 58pt 42.5pt 56pt 42.5pt; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.4pt; line-height: 1.5; color: #1e293b; margin: 0; }
    p { margin: 0 0 6pt; }
    .page-break { page-break-before: always; }
    .avoid-break { page-break-inside: avoid; }
    .muted { color: #64748b; }
    .small { font-size: 7pt; }
    .strong { font-weight: bold; }
    .num { text-align: right; white-space: nowrap; }
    .center { text-align: center; }

    .watermark { position: fixed; top: 330pt; left: -40pt; width: 600pt; text-align: center; font-size: 46pt; font-weight: bold; color: #fdeeee; transform: rotate(-32deg); z-index: -1; letter-spacing: 2pt; }

    /* Cover */
    .cover-band { position: absolute; top: -58pt; left: -42.5pt; width: 595.3pt; height: 372pt; background: #0b1f1a; color: #fff; }
    .cover-band .inner { padding: 46pt 48pt 0 48pt; }
    .cover-accent { position: absolute; left: 0; bottom: 0; width: 595.3pt; height: 5pt; background: #10b981; }
    .brand { font-size: 11pt; font-weight: bold; color: #fff; letter-spacing: .5pt; }
    .brand img { height: 26pt; }
    .pill { display: inline-block; padding: 3pt 9pt; border-radius: 10pt; font-size: 7pt; font-weight: bold; letter-spacing: .4pt; }
    .pill-ok { background: #d1fae5; color: #065f46; }
    .pill-wait { background: #fef3c7; color: #92400e; }
    .pill-bad { background: #fee2e2; color: #991b1b; }
    .cover-kicker { font-size: 8pt; letter-spacing: 1.6pt; text-transform: uppercase; color: #6ee7b7; margin-top: 64pt; }
    .cover-title { font-size: 23pt; line-height: 1.2; font-weight: bold; margin: 8pt 0 6pt; color: #fff; }
    .cover-sub { font-size: 8.5pt; color: #a7c4bb; width: 400pt; }
    .cover-company { margin-top: 30pt; font-size: 15pt; font-weight: bold; color: #fff; }
    .cover-legal { font-size: 8.5pt; color: #a7c4bb; margin-top: 2pt; }
    .cover-spacer { height: 336pt; }
    .meta td { padding: 4.5pt 0; border-bottom: .5pt solid #e2e8f0; font-size: 8.2pt; }
    .meta td.k { color: #64748b; width: 44%; }
    .meta td.v { font-weight: bold; color: #0f172a; }
    .total-card { background: #f0fdf4; border: .8pt solid #bbf7d0; border-radius: 6pt; padding: 12pt 14pt; }
    .total-card .label { font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; color: #047857; font-weight: bold; }
    .total-card .value { font-size: 24pt; font-weight: bold; color: #0f172a; line-height: 1.15; margin-top: 3pt; }
    .total-card .unit { font-size: 9pt; color: #475569; font-weight: normal; }
    .scope-line td { padding: 3pt 0; font-size: 7.8pt; }
    .dot { display: inline-block; width: 7pt; height: 7pt; border-radius: 4pt; margin-right: 4pt; }
    .chip { display: inline-block; border: .6pt solid #cbd5e1; border-radius: 3pt; padding: 2pt 6pt; margin: 0 3pt 4pt 0; font-size: 6.8pt; color: #334155; background: #f8fafc; }
    .qr-box { border: .6pt solid #e2e8f0; border-radius: 6pt; padding: 8pt; }

    /* Headings */
    .section-head { border-bottom: 1.2pt solid #0f172a; padding-bottom: 5pt; margin: 0 0 12pt; }
    .section-head .no { color: #059669; font-weight: bold; font-size: 9pt; letter-spacing: .5pt; }
    .section-head h2 { margin: 1pt 0 0; font-size: 15pt; color: #0f172a; line-height: 1.25; }
    h3 { font-size: 10pt; color: #0f172a; margin: 14pt 0 6pt; }
    h3 .no { color: #059669; margin-right: 4pt; }
    h4 { font-size: 8.4pt; color: #334155; margin: 10pt 0 4pt; text-transform: uppercase; letter-spacing: .5pt; }

    /* Tables */
    table { width: 100%; border-collapse: collapse; }
    table.data th { background: #f1f5f9; color: #334155; font-size: 6.8pt; text-transform: uppercase; letter-spacing: .3pt; text-align: left; padding: 5pt 5pt; border-bottom: .9pt solid #94a3b8; vertical-align: bottom; }
    table.data td { padding: 4.5pt 5pt; border-bottom: .5pt solid #e2e8f0; vertical-align: top; }
    table.data th.num { text-align: right; }
    table.data tr.sub td { background: #f8fafc; font-weight: bold; border-top: .7pt solid #cbd5e1; }
    table.data tr.total td { background: #0f172a; color: #fff; font-weight: bold; border-bottom: none; }
    table.data tr.group td { background: #fff; font-weight: bold; color: #0f172a; padding-top: 8pt; border-bottom: .9pt solid #cbd5e1; }
    table.data tr.dim td { color: #94a3b8; }
    table.kv td { padding: 5pt 6pt; border-bottom: .5pt solid #e2e8f0; vertical-align: top; }
    table.kv td.k { width: 32%; color: #475569; font-weight: bold; background: #f8fafc; }

    .bar { height: 5pt; background: #e2e8f0; border-radius: 3pt; width: 100%; }
    .bar div { height: 5pt; border-radius: 3pt; }
    .kpi td { width: 25%; padding: 0 3pt; vertical-align: top; }
    .kpi .card { border: .7pt solid #e2e8f0; border-radius: 5pt; padding: 9pt 10pt; }
    .kpi .lbl { font-size: 6.8pt; text-transform: uppercase; letter-spacing: .4pt; color: #64748b; font-weight: bold; }
    .kpi .val { font-size: 14pt; font-weight: bold; color: #0f172a; margin-top: 3pt; line-height: 1.2; }
    .kpi .u { font-size: 7pt; color: #64748b; }
    .kpi .chg { font-size: 7pt; margin-top: 3pt; }
    .up { color: #b91c1c; }
    .down { color: #047857; }
    .callout { border-left: 3pt solid #10b981; background: #f0fdf4; padding: 8pt 10pt; margin: 8pt 0; }
    .callout.warn { border-left-color: #d97706; background: #fffbeb; }
    .callout.info { border-left-color: #0284c7; background: #f0f9ff; }
    .callout.bad { border-left-color: #dc2626; background: #fef2f2; }
    .formula { border: .7pt dashed #94a3b8; border-radius: 4pt; padding: 8pt 10pt; text-align: center; font-weight: bold; color: #0f172a; background: #f8fafc; margin: 6pt 0 10pt; }
    ul.list { margin: 0 0 6pt; padding-left: 12pt; }
    ul.list li { margin-bottom: 3pt; }
    .toc td { padding: 6pt 0; border-bottom: .5pt dotted #cbd5e1; font-size: 9pt; }
    .toc td.no { width: 28pt; color: #059669; font-weight: bold; }
    .sign-box { border: .7pt solid #cbd5e1; border-radius: 4pt; height: 70pt; padding: 6pt 8pt; }
</style>
</head>
<body>

@unless ($verified)
    <div class="watermark">{{ $t('draft') }}</div>
@endunless

{{-- ============================ COVER ============================ --}}
<div class="cover-band">
    <div class="inner">
        <table>
            <tr>
                <td class="brand">
                    @if ($brand['logo'])
                        <img src="{{ $brand['logo'] }}" alt="">
                    @else
                        {{ $brand['name'] }}
                    @endif
                </td>
                <td style="text-align:right">
                    <span class="pill {{ $verified ? 'pill-ok' : ($status === 'rejected' ? 'pill-bad' : 'pill-wait') }}">
                        {{ $verified ? $t('verified_mark') : $t('draft') }}
                    </span>
                </td>
            </tr>
        </table>

        <div class="cover-kicker">{{ $periodType }} · {{ $periodShort }}</div>
        <div class="cover-title">{{ $t('doc_title') }}</div>
        <div class="cover-sub">{{ $t('doc_subtitle') }}</div>

        <table style="margin-top:30pt">
            <tr>
                @if ($companyLogo)
                    <td style="width:62pt;vertical-align:middle"><div style="background:#fff;border-radius:6pt;padding:5pt;width:52pt;text-align:center"><img src="{{ $companyLogo }}" style="max-width:42pt;max-height:42pt" alt=""></div></td>
                @endif
                <td style="vertical-align:middle">
                    <div class="cover-company" style="margin-top:0">{{ $company->name }}</div>
                    @if ($company->legal_name && $company->legal_name !== $company->name)
                        <div class="cover-legal">{{ $company->legal_name }}</div>
                    @endif
                    <div class="cover-legal">{{ $periodRange }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="cover-accent"></div>
</div>
<div class="cover-spacer"></div>

<table>
    <tr>
        <td style="width:50%;vertical-align:top;padding-right:14pt">
            <table class="meta">
                <tr><td class="k">{{ $t('cover.report_no') }}</td><td class="v">{{ $report->report_code }}</td></tr>
                <tr><td class="k">{{ $t('cover.version') }}</td><td class="v">{{ $version }}</td></tr>
                <tr><td class="k">{{ $t('cover.reporting_period') }}</td><td class="v">{{ $periodRange }}</td></tr>
                <tr><td class="k">{{ $t('cover.issue_date') }}</td><td class="v">{{ $date($report->snapshot_at ?? $report->created_at) }}</td></tr>
                <tr><td class="k">{{ $t('cover.status') }}</td><td class="v">{{ $t('status.'.$status) }}</td></tr>
            </table>
        </td>
        <td style="width:50%;vertical-align:top">
            <div class="total-card">
                <div class="label">{{ $t('cover.total_emissions') }}</div>
                <div class="value">{{ $n($total) }} <span class="unit">tCO₂e</span></div>
                <table class="scope-line" style="margin-top:8pt">
                    @foreach ($totals as $scope => $value)
                        <tr>
                            <td style="width:42%"><span class="dot" style="background:{{ $colors[$scope] }}"></span>{{ $scopeName($scope) }}</td>
                            <td style="width:30%">{!! $bar($doc['shares'][$scope], $colors[$scope]) !!}</td>
                            <td class="num strong">{{ $n($value) }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </td>
    </tr>
</table>

<table style="margin-top:22pt">
    <tr>
        <td style="vertical-align:top;padding-right:14pt">
            <div class="small muted strong" style="text-transform:uppercase;letter-spacing:.6pt;margin-bottom:5pt">{{ $t('cover.aligned') }}</div>
            <span class="chip">ISO 14064-1:2018</span>
            <span class="chip">GHG Protocol</span>
            <span class="chip">TSRS 2</span>
            <span class="chip">ESRS E1 (CSRD)</span>
            <span class="chip">ISO 14064-3:2019</span>
            <span class="chip">{{ $tr ? '7552 sayılı İklim Kanunu' : 'Turkish Climate Law No. 7552' }}</span>
        </td>
        @if ($qrCode)
            <td style="width:180pt;vertical-align:top">
                <div class="qr-box">
                    <table>
                        <tr>
                            <td style="width:62pt"><img src="{{ $qrCode }}" style="width:58pt;height:58pt" alt=""></td>
                            <td class="small muted" style="vertical-align:middle">{{ $t('cover.scan') }}<br><span class="strong" style="color:#0f172a">{{ $report->report_code }}</span></td>
                        </tr>
                    </table>
                </div>
            </td>
        @endif
    </tr>
</table>

{{-- ============================ DOCUMENT CONTROL + TOC ============================ --}}
<div class="page-break"></div>
<div class="section-head"><h2>{{ $t('control.title') }}</h2></div>
<table class="kv">
    <tr><td class="k">{{ $t('control.organization') }}</td><td>{{ $company->name }}</td></tr>
    @if ($company->legal_name)
        <tr><td class="k">{{ $t('control.legal_name') }}</td><td>{{ $company->legal_name }}</td></tr>
    @endif
    <tr><td class="k">{{ $t('cover.report_no') }}</td><td>{{ $report->report_code }} · {{ $version }}</td></tr>
    <tr><td class="k">{{ $t('cover.reporting_period') }}</td><td>{{ $periodType }} · {{ $periodRange }}</td></tr>
    <tr><td class="k">{{ $t('cover.issue_date') }}</td><td>{{ $date($report->created_at) }}</td></tr>
    <tr><td class="k">{{ $t('control.snapshot') }}</td><td>{{ $report->snapshot_at ? $report->snapshot_at->format('d.m.Y H:i') : '—' }}</td></tr>
    <tr><td class="k">{{ $t('cover.status') }}</td><td>{{ $t('status.'.$status) }}@if ($v['verified_at']) · {{ $date($v['verified_at']) }}@endif</td></tr>
    <tr><td class="k">{{ $t('control.prepared_with') }}</td><td>{{ $brand['name'] }} · {{ $brand['host'] }}</td></tr>
    <tr><td class="k">{{ $t('control.hash') }}</td><td class="small muted">{{ $t('control.hash_note') }}</td></tr>
</table>

<h3 style="margin-top:26pt">{{ $t('control.contents') }}</h3>
<table class="toc">
    @foreach (range(1, 8) as $i)
        <tr><td class="no">{{ $i }}.</td><td>{{ $t('toc.'.$i) }}</td></tr>
    @endforeach
    <tr><td class="no">A</td><td>{{ $t('toc.a') }}</td></tr>
    <tr><td class="no">B</td><td>{{ $t('toc.b') }}</td></tr>
</table>

{{-- ============================ 1. EXECUTIVE SUMMARY ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">01</div><h2>{{ $t('toc.1') }}</h2></div>
<p>{{ $t('summary.intro', ['company' => $company->name, 'period' => $periodRange]) }}</p>

<h4>{{ $t('summary.key_figures') }}</h4>
<table class="kpi" style="margin:0 -3pt">
    <tr>
        <td>
            <div class="card" style="border-top:3pt solid #0f172a">
                <div class="lbl">{{ $t('total') }}</div>
                <div class="val">{{ $n($total) }}</div>
                <div class="u">tCO₂e</div>
                <div class="chg {{ ($doc['change'] ?? 0) > 0 ? 'up' : 'down' }}">
                    @if ($doc['change'] !== null) {{ $signed($doc['change']) }} {{ $t('summary.vs_previous', ['year' => $previous['year']]) }} @else <span class="muted">—</span> @endif
                </div>
            </div>
        </td>
        @foreach ($totals as $scope => $value)
            @php $c = $previous ? $change($value, $previous['scopes'][$scope]) : null; @endphp
            <td>
                <div class="card" style="border-top:3pt solid {{ $colors[$scope] }}">
                    <div class="lbl">{{ $scopeName($scope) }}</div>
                    <div class="val">{{ $n($value) }}</div>
                    <div class="u">tCO₂e · {{ $pct($doc['shares'][$scope]) }}</div>
                    <div class="chg {{ ($c ?? 0) > 0 ? 'up' : 'down' }}">@if ($c !== null) {{ $signed($c) }} @else <span class="muted">—</span> @endif</div>
                </div>
            </td>
        @endforeach
    </tr>
</table>
@if (! $previous)
    <p class="small muted" style="margin-top:4pt">{{ $t('summary.no_previous') }}</p>
@endif

<table style="margin-top:14pt" class="avoid-break">
    <tr>
        <td style="width:42%;vertical-align:top;padding-right:12pt">
            <h4 style="margin-top:0">{{ $t('emissions.distribution') }}</h4>
            @if ($chart)
                <div class="center"><img src="{{ $chart }}" style="width:150pt;height:150pt" alt=""></div>
                <table class="scope-line" style="margin-top:8pt">
                    @foreach ($totals as $scope => $value)
                        <tr>
                            <td><span class="dot" style="background:{{ $colors[$scope] }}"></span>{{ $scopeName($scope) }}</td>
                            <td class="num">{{ $n($value) }} tCO₂e</td>
                            <td class="num strong" style="width:42pt">{{ $pct($doc['shares'][$scope]) }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                <p class="muted">{{ $t('not_available') }}</p>
            @endif
        </td>
        <td style="vertical-align:top">
            <h4 style="margin-top:0">{{ $t('summary.highlights') }}</h4>
            <ul class="list">
                <li>{{ $t('summary.h_total', ['value' => $n($total)]) }}</li>
                @if ($largestScope)
                    <li>{{ $t('summary.h_largest_scope', ['scope' => $scopeName($largestScope), 'share' => $n($doc['shares'][$largestScope], 1)]) }}</li>
                @endif
                @if ($top)
                    <li>{{ $t('summary.h_top_source', ['name' => $top['name'], 'share' => $n($top['share'], 1)]) }}</li>
                @endif
                @if ($doc['change'] !== null)
                    <li>{{ $t($doc['change'] <= 0 ? 'summary.h_change_down' : 'summary.h_change_up', ['value' => $n(abs($doc['change']), 1)]) }}</li>
                @endif
                <li>{{ $t('summary.h_documented', ['value' => $n($q['documented'], 1)]) }}</li>
                @if ($doc['intensity']['employee'] !== null)
                    <li>{{ $t('summary.h_intensity_employee', ['value' => $n($doc['intensity']['employee'], 2)]) }}</li>
                @endif
            </ul>
            <div class="callout {{ $verified ? '' : ($status === 'rejected' ? 'bad' : 'warn') }}" style="margin-top:10pt">
                <span class="strong">{{ $t('verification.status') }}:</span> {{ $t('status.'.$status) }}
            </div>
        </td>
    </tr>
</table>

@if ($doc['topSources']->isNotEmpty())
    <h4 style="margin-top:16pt">{{ $t('summary.top_sources') }}</h4>
    <table class="data avoid-break">
        <thead><tr><th style="width:5%">#</th><th style="width:38%">{{ $t('inventory.source') }}</th><th>{{ $tr ? 'Kapsam' : 'Scope' }}</th><th class="num" style="text-transform:none">tCO₂e</th><th class="num">{{ $t('share') }}</th><th style="width:22%"></th></tr></thead>
        <tbody>
            @foreach ($doc['topSources'] as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td><span class="dot" style="background:{{ $colors[$row['scope']] }}"></span>{{ $scopeName($row['scope']) }}</td>
                    <td class="num strong">{{ $n($row['t']) }}</td>
                    <td class="num">{{ $pct($row['share']) }}</td>
                    <td style="vertical-align:middle">{!! $bar($row['share'], $colors[$row['scope']]) !!}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

{{-- ============================ 2. ORGANISATION + 3. BASIS ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">02</div><h2>{{ $t('org.title') }}</h2></div>
<table class="kv">
    <tr><td class="k">{{ $t('org.name') }}</td><td>{{ $company->name }}</td></tr>
    @if ($company->legal_name)<tr><td class="k">{{ $t('org.legal_name') }}</td><td>{{ $company->legal_name }}</td></tr>@endif
    @if ($orgType)<tr><td class="k">{{ $t('org.type') }}</td><td>{{ $t('org_types.'.$orgType) }}</td></tr>@endif
    <tr><td class="k">{{ $t('org.sector') }}</td><td>{{ $company->sector ?: '—' }}</td></tr>
    <tr><td class="k">{{ $t('org.nace') }}</td><td>{{ $company->nace_code ?: '—' }}</td></tr>
    <tr><td class="k">{{ $t('org.employees') }}</td><td>{{ $company->employee_count ? $n($company->employee_count, 0) : '—' }}</td></tr>
    <tr><td class="k">{{ $t('org.revenue') }}</td><td>{{ $company->annual_revenue ? ($tr ? $n($company->annual_revenue, 0).' TL' : 'TRY '.$n($company->annual_revenue, 0)) : '—' }}</td></tr>
    @if ($company->tax_number)<tr><td class="k">{{ $t('org.tax') }}</td><td>{{ $company->tax_number }}@if ($company->tax_office) · {{ $company->tax_office }}@endif</td></tr>@endif
    <tr><td class="k">{{ $t('org.address') }}</td><td>{{ collect([$company->address, $company->district, $company->city, $company->country])->filter()->implode(', ') ?: '—' }}</td></tr>
    <tr><td class="k">{{ $t('org.contact') }}</td><td>{{ collect([$company->contact_email, $company->phone, $company->website])->filter()->implode(' · ') ?: '—' }}</td></tr>
</table>
<div class="callout info"><span class="strong">{{ $t('org.responsible') }}.</span> {{ $t('org.responsible_text') }}</div>

@if (collect($doc['facilities'])->filter(fn ($f) => $f['name'] !== '')->isNotEmpty())
    <h4>{{ $t('org.facilities') }}</h4>
    <table class="data avoid-break">
        <thead><tr><th style="width:40%">{{ $t('org.facility') }}</th>@foreach ([1, 2, 3] as $s)<th class="num">{{ $scopeName($s) }}</th>@endforeach<th class="num" style="text-transform:none">{{ $t('total') }} (tCO₂e)</th><th class="num">{{ $t('share') }}</th></tr></thead>
        <tbody>
            @foreach ($doc['facilities'] as $f)
                <tr>
                    <td>{{ $f['name'] !== '' ? $f['name'] : $t('org.facility_unassigned') }}</td>
                    @foreach ([1, 2, 3] as $s)<td class="num">{{ $n($f['scopes'][$s]) }}</td>@endforeach
                    <td class="num strong">{{ $n($f['total']) }}</td>
                    <td class="num">{{ $pct($total > 0 ? $f['total'] / $total * 100 : 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<div class="page-break"></div>
<div class="section-head"><div class="no">03</div><h2>{{ $t('basis.title') }}</h2></div>
<h3 style="margin-top:0"><span class="no">3.1</span>{{ $t('basis.standards') }}</h3>
<ul class="list">
    @foreach (['std_iso', 'std_ghg', 'std_tsrs', 'std_esrs', 'std_tr', 'std_iso3'] as $key)
        <li>{{ $t('basis.'.$key) }}</li>
    @endforeach
</ul>
<table class="kv" style="margin-top:6pt">
    <tr><td class="k">{{ $t('basis.consolidation') }}</td><td>{{ $t('basis.operational_control') }}</td></tr>
    <tr><td class="k">{{ $t('basis.org_boundary') }}</td><td>{{ $t('basis.org_boundary_text') }}</td></tr>
    <tr><td class="k">{{ $t('basis.rep_boundary') }}</td><td>{{ $t('basis.rep_boundary_text') }}</td></tr>
    <tr><td class="k">{{ $t('basis.period') }}</td><td>{{ $periodType }} · {{ $periodRange }}</td></tr>
    <tr><td class="k">{{ $t('basis.base_year') }}</td><td>{{ $company->base_year ? $t('basis.base_year_text', ['year' => $company->base_year]) : $t('basis.base_year_missing') }}</td></tr>
    <tr><td class="k">{{ $t('basis.gases') }}</td><td>{{ $t('basis.gases_text') }}</td></tr>
    <tr><td class="k">{{ $t('basis.gwp') }}</td><td>{{ $t('basis.gwp_text') }}</td></tr>
    <tr><td class="k">{{ $t('basis.materiality') }}</td><td>{{ $t('basis.materiality_text') }}</td></tr>
</table>

@php
    $isoMeta = config('ghg.iso_categories');
    $isoLabel = fn (string $code) => $isoMeta[$code][$lang] ?? $isoMeta[$code]['tr'] ?? $code;
    $groupColor = fn (int $g) => $colors[min($g, 3)];
    $statusClass = ['included' => '#047857', 'not_applicable' => '#64748b', 'excluded' => '#b45309', 'no_data' => '#b91c1c', 'no_source' => '#94a3b8'];
@endphp
<div class="page-break"></div>
<h3 style="margin-top:0"><span class="no">3.2</span>{{ $t('basis.categories_title') }}</h3>
<p class="small muted">{{ $t('basis.categories_intro') }}</p>
<table class="data">
    <thead><tr><th style="width:7%">{{ $t('emissions.code') }}</th><th style="width:36%">ISO 14064-1:2018</th><th style="width:17%">{{ $t('emissions.scope3_status') }}</th><th class="num" style="text-transform:none">tCO₂e</th><th style="width:28%">{{ $t('basis.reason') }}</th></tr></thead>
    <tbody>
        @foreach (collect($doc['categoryStatus'])->groupBy(fn ($c) => (int) $c['code'][0]) as $group => $cats)
            <tr class="group"><td colspan="5"><span class="dot" style="background:{{ $groupColor($group) }}"></span>{{ $t('emissions.iso.'.$group) }}</td></tr>
            @foreach ($cats as $c)
                <tr class="{{ $c['status'] === 'included' ? '' : 'dim' }}">
                    <td>{{ $c['code'] }}</td>
                    <td style="color:#1e293b">{{ $isoLabel($c['code']) }}</td>
                    <td class="strong" style="color:{{ $statusClass[$c['status']] ?? '#64748b' }}">{{ $t('basis.cat_status.'.$c['status']) }}</td>
                    <td class="num" style="color:#1e293b">{{ $c['status'] === 'included' ? $n($c['t']) : '—' }}</td>
                    <td class="small" style="color:#475569">{{ $c['reason'] ?: ($c['status'] === 'included' ? $t('basis.sources_count', ['count' => $c['count']]) : '—') }}</td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>

@php $mat = $doc['materiality']; @endphp
<h3><span class="no">3.3</span>{{ $t('basis.materiality_title') }}</h3>
@if (count($mat['items']))
    <p class="small muted">{{ $t('basis.materiality_intro', ['limit' => $n(100 - $mat['threshold'], 0), 'threshold' => $n($mat['threshold'], 0)]) }}</p>
    <table class="data">
        <thead><tr><th style="width:4%">#</th><th style="width:40%">{{ $t('basis.item') }}</th><th style="width:6%">{{ $t('emissions.code') }}</th><th class="num" style="width:9%;text-transform:none">tCO₂e</th><th class="num" style="width:10%">{{ $t('basis.share_total') }}</th><th class="num" style="width:10%">{{ $t('basis.share_indirect') }}</th><th class="num" style="width:10%">{{ $t('basis.cumulative') }}</th><th style="width:11%">{{ $t('basis.assessment') }}</th></tr></thead>
        <tbody>
            @foreach ($mat['items'] as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item['name'] }}</td>
                    <td>{{ $item['iso'] }}</td>
                    <td class="num">{{ $n($item['t'], 3) }}</td>
                    <td class="num">{{ $pct($item['share_total']) }}</td>
                    <td class="num">{{ $pct($item['share']) }}</td>
                    <td class="num">{{ $pct($item['cumulative']) }}</td>
                    <td class="strong" style="color:{{ $item['significant'] ? '#047857' : '#94a3b8' }}">{{ $t($item['significant'] ? 'basis.significant' : 'basis.not_significant') }}</td>
                </tr>
            @endforeach
            <tr class="sub"><td></td><td colspan="2">{{ $t('total') }}</td><td class="num">{{ $n($mat['indirect_total'], 3) }}</td><td class="num">{{ $pct($total > 0 ? $mat['indirect_total'] / $total * 100 : 0) }}</td><td class="num">{{ $pct(100, 0) }}</td><td></td><td></td></tr>
        </tbody>
    </table>
    <p class="small muted" style="margin-top:4pt">{{ $t('basis.materiality_note') }}</p>
@else
    <p class="muted">{{ $t('basis.no_indirect') }}</p>
@endif

{{-- ============================ 4. EMISSIONS ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">04</div><h2>{{ $t('emissions.title') }}</h2></div>

<h3 style="margin-top:0"><span class="no">4.1</span>{{ $t('emissions.esrs_table') }}</h3>
<p class="small muted">{{ $t('emissions.esrs_note') }}</p>
@php
    $esrsRows = [
        ['emissions.scope1', 1],
        ['emissions.scope2_lb', 2],
        ['emissions.scope2_mb', 2],
        ['emissions.scope3_gross', 3],
    ];
    $col = fn ($set, $scope) => $set ? $set['scopes'][$scope] : null;
    $eb = $doc['energy']['balance'];
    $marketDiffers = abs($doc['scope2_market'] - $totals[2]) > 0.0005;
    $totalMarket = $total - $totals[2] + $doc['scope2_market'];
@endphp
<table class="data">
    <thead>
        <tr>
            <th style="width:38%">{{ $t('emissions.indicator') }} <span style="text-transform:none">(tCO₂e)</span></th>
            @if ($base)<th class="num">{{ $t('emissions.base', ['year' => $base['year']]) }}</th>@endif
            @if ($previous)<th class="num">{{ $t('emissions.previous', ['year' => $previous['year']]) }}</th>@endif
            <th class="num">{{ $t('emissions.current') }} ({{ $periodShort }})</th>
            @if ($previous)<th class="num">{{ $t('emissions.change') }}</th>@endif
        </tr>
    </thead>
    <tbody>
        @foreach ($esrsRows as [$key, $scope])
            @php
                $market = $key === 'emissions.scope2_mb';
                $current = $market ? $doc['scope2_market'] : $totals[$scope];
            @endphp
            <tr>
                <td><span class="dot" style="background:{{ $colors[$scope] }}"></span>{{ $t($key) }}@if ($market)<sup>*</sup>@endif</td>
                @if ($base)<td class="num">{{ $market && $marketDiffers ? '—' : $n($col($base, $scope)) }}</td>@endif
                @if ($previous)<td class="num">{{ $market && $marketDiffers ? '—' : $n($col($previous, $scope)) }}</td>@endif
                <td class="num strong">{{ $n($current) }}</td>
                @if ($previous)<td class="num">{{ $market && $marketDiffers ? '—' : $signed($change($current, $col($previous, $scope))) }}</td>@endif
            </tr>
        @endforeach
        @foreach (['emissions.total_lb' => $total, 'emissions.total_mb' => $totalMarket] as $key => $value)
            <tr class="{{ $loop->last ? 'total' : 'sub' }}">
                <td>{{ $t($key) }}</td>
                @if ($base)<td class="num">{{ $loop->last && $marketDiffers ? '—' : $n($base['total']) }}</td>@endif
                @if ($previous)<td class="num">{{ $loop->last && $marketDiffers ? '—' : $n($previous['total']) }}</td>@endif
                <td class="num">{{ $n($value) }}</td>
                @if ($previous)<td class="num">{{ $loop->last && $marketDiffers ? '—' : $signed($change($value, $previous['total'])) }}</td>@endif
            </tr>
        @endforeach
    </tbody>
</table>
<p class="small muted" style="margin-top:5pt">*
    @if ($eb['certificate_kwh'] > 0 || $eb['residual_mix_factor'] !== null)
        {{ $t('emissions.scope2_mb_note_certs', [
            'certs' => $n($eb['certificate_kwh'], 0),
            'factor' => $eb['residual_mix_factor'] !== null
                ? $t('emissions.residual_used', ['value' => $n($eb['residual_mix_factor'], 4)])
                : $t('emissions.grid_used', ['value' => $n($eb['grid_factor'], 4)]),
        ]) }}
    @else
        {{ $t('emissions.scope2_mb_note') }}
    @endif
</p>
@if (($previous['source'] ?? null) === 'inventory' || ($base['source'] ?? null) === 'inventory')
    <p class="small muted">{{ $t('emissions.from_inventory') }}</p>
@endif

<h3><span class="no">4.2</span>{{ $t('emissions.iso_sub_title') }}</h3>
@php $prevSubs = $previous['subs'] ?? null; @endphp
<table class="data">
    <thead>
        <tr>
            <th style="width:6%">{{ $t('emissions.code') }}</th>
            <th style="width:{{ $prevSubs ? 50 : 60 }}%">ISO 14064-1:2018</th>
            @if ($prevSubs)<th class="num" style="width:10%;text-transform:none">{{ $previous['year'] }}<br>tCO₂e</th>@endif
            <th class="num" style="width:10%;text-transform:none">{{ $periodShort }}<br>tCO₂e</th>
            <th class="num" style="width:10%">{{ $t('share') }}</th>
            <th style="width:14%"></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($doc['iso'] as $group => $value)
            @php
                $share = $total > 0 ? $value / $total * 100 : 0;
                $subs = collect($doc['isoSubs'])->filter(fn ($v, $code) => (int) $code[0] === $group && ($v > 0 || ($prevSubs[$code] ?? 0) > 0));
            @endphp
            <tr class="group">
                <td colspan="2"><span class="dot" style="background:{{ $groupColor($group) }}"></span>{{ $t('emissions.iso.'.$group) }}</td>
                @if ($prevSubs)<td class="num">{{ $n(collect($prevSubs)->filter(fn ($v, $code) => (int) $code[0] === $group)->sum()) }}</td>@endif
                <td class="num">{{ $value > 0 ? $n($value) : $t('not_reported') }}</td>
                <td class="num">{{ $value > 0 ? $pct($share) : '—' }}</td>
                <td style="vertical-align:middle">{!! $bar($share, $groupColor($group)) !!}</td>
            </tr>
            @foreach ($subs as $code => $sub)
                <tr>
                    <td class="muted">{{ $code }}</td>
                    <td>{{ $isoLabel($code) }}</td>
                    @if ($prevSubs)<td class="num muted">{{ $n($prevSubs[$code] ?? 0) }}</td>@endif
                    <td class="num">{{ $n($sub) }}</td>
                    <td class="num muted">{{ $pct($total > 0 ? $sub / $total * 100 : 0) }}</td>
                    <td></td>
                </tr>
            @endforeach
        @endforeach
        <tr class="total"><td colspan="2">{{ $t('total') }}</td>@if ($prevSubs)<td class="num">{{ $n($previous['total']) }}</td>@endif<td class="num">{{ $n($total) }}</td><td class="num">{{ $pct(100, 0) }}</td><td></td></tr>
    </tbody>
</table>

@php
    $gasCols = ['co2' => 'CO₂', 'ch4' => 'CH₄', 'n2o' => 'N₂O', 'hfc' => 'HFC'];
    $gb = collect($doc['gasesByGroup'])->map(fn ($g) => $g + ['f_other' => $g['pfc'] + $g['sf6'] + $g['nf3'] + $g['other']]);
    $gTotals = $gb->reduce(fn ($c, $g) => collect($g)->map(fn ($v, $k) => ($c[$k] ?? 0) + $v)->all(), []);
@endphp
<div class="avoid-break">
<h3><span class="no">4.3</span>{{ $t('emissions.gas_by_cat_title') }}</h3>
<table class="data">
    <thead>
        <tr>
            <th style="width:22%">ISO 14064-1</th>
            @foreach ($gasCols as $label)<th class="num" style="text-transform:none">{{ $label }}</th>@endforeach
            <th class="num" style="text-transform:none">{{ $t('emissions.other_f') }}</th>
            <th class="num">{{ $t('emissions.unsplit_short') }}</th>
            <th class="num">{{ $t('total') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($gb as $group => $g)
            <tr class="{{ $doc['iso'][$group] > 0 ? '' : 'dim' }}">
                <td>{{ $tr ? 'Kategori' : 'Category' }} {{ $group }}</td>
                @foreach (array_keys($gasCols) as $k)<td class="num">{{ $n($g[$k], 3) }}</td>@endforeach
                <td class="num">{{ $n($g['f_other'], 3) }}</td>
                <td class="num">{{ $n($g['unsplit'], 3) }}</td>
                <td class="num strong">{{ $n($doc['iso'][$group], 3) }}</td>
            </tr>
        @endforeach
        <tr class="sub">
            <td>{{ $t('total') }}</td>
            @foreach (array_keys($gasCols) as $k)<td class="num">{{ $n($gTotals[$k] ?? 0, 3) }}</td>@endforeach
            <td class="num">{{ $n($gTotals['f_other'] ?? 0, 3) }}</td>
            <td class="num">{{ $n($gTotals['unsplit'] ?? 0, 3) }}</td>
            <td class="num">{{ $n($total, 3) }}</td>
        </tr>
        <tr>
            <td class="muted">{{ $t('share') }}</td>
            @foreach (array_keys($gasCols) as $k)<td class="num muted">{{ $pct($total > 0 ? ($gTotals[$k] ?? 0) / $total * 100 : 0) }}</td>@endforeach
            <td class="num muted">{{ $pct($total > 0 ? ($gTotals['f_other'] ?? 0) / $total * 100 : 0) }}</td>
            <td class="num muted">{{ $pct($total > 0 ? ($gTotals['unsplit'] ?? 0) / $total * 100 : 0) }}</td>
            <td class="num muted">{{ $pct(100, 0) }}</td>
        </tr>
    </tbody>
</table>
<p class="small muted" style="margin-top:4pt">{{ $t('emissions.gas_by_cat_note') }}</p>
</div>
<div class="callout info avoid-break"><span class="strong">{{ $t('emissions.removals') }}.</span> {{ $t('emissions.removals_text') }}</div>

<div class="avoid-break">
<h3><span class="no">4.4</span>{{ $t('emissions.scope3_title') }}</h3>
<table class="data">
    <thead><tr><th style="width:6%">#</th><th>{{ $tr ? 'Kategori' : 'Category' }}</th><th style="width:34%">{{ $t('emissions.scope3_status') }}</th><th class="num" style="text-transform:none">tCO₂e</th></tr></thead>
    <tbody>
        @foreach ($doc['scope3']['categories'] as $cat => $value)
            <tr class="{{ $value > 0 ? '' : 'dim' }}">
                <td>{{ $cat }}</td>
                <td>{{ $t('emissions.scope3.'.$cat) }}</td>
                <td>{{ $value > 0 ? $t('emissions.scope3_reported') : $t('emissions.scope3_excluded') }}</td>
                <td class="num">{{ $value > 0 ? $n($value) : '—' }}</td>
            </tr>
        @endforeach
        @if ($doc['scope3']['other'] > 0)
            <tr>
                <td>–</td>
                <td>{{ $t('emissions.scope3_other') }}</td>
                <td>{{ $t('emissions.scope3_reported') }}</td>
                <td class="num">{{ $n($doc['scope3']['other']) }}</td>
            </tr>
        @endif
        <tr class="sub"><td></td><td>{{ $scopeName(3) }} · {{ $t('total') }}</td><td></td><td class="num">{{ $n($totals[3]) }}</td></tr>
    </tbody>
</table>
</div>

<div class="avoid-break">
<h3><span class="no">4.5</span>{{ $t('emissions.energy_title') }}</h3>
@if (count($doc['energy']['items']))
    <table class="data">
        <thead><tr><th>{{ $t('emissions.energy_type') }}</th><th class="num">{{ $t('emissions.quantity') }}</th><th class="num">{{ $t('emissions.conversion') }}</th><th class="num">MWh</th><th class="num">{{ $t('share') }}</th></tr></thead>
        <tbody>
            @foreach ($doc['energy']['items'] as $item)
                <tr>
                    <td>{{ $t('emissions.energy.'.$item['type']) }}</td>
                    <td class="num">{{ $n($item['quantity'], 0) }} {{ $item['unit'] }}</td>
                    <td class="num">{{ $n($item['factor'], 2) }} kWh/{{ $item['unit'] }}</td>
                    <td class="num">{{ $n($item['mwh'], 1) }}</td>
                    <td class="num">{{ $pct($doc['energy']['total'] > 0 ? $item['mwh'] / $doc['energy']['total'] * 100 : 0) }}</td>
                </tr>
            @endforeach
            <tr class="sub"><td>{{ $t('total') }}</td><td></td><td></td><td class="num">{{ $n($doc['energy']['total'], 1) }}</td><td class="num">{{ $pct(100, 0) }}</td></tr>
        </tbody>
    </table>
    <p class="small muted" style="margin-top:4pt">{{ $t('emissions.energy_note') }}</p>
@else
    <p class="muted">{{ $t('emissions.no_energy') }}</p>
@endif
</div>

@if ($eb['grid_kwh'] > 0 || $eb['solar_generated_kwh'] > 0)
    <div class="avoid-break">
    <h4>{{ $t('emissions.energy_balance') }}</h4>
    <table class="data">
        <tbody>
            <tr><td style="width:62%">{{ $t('emissions.grid_import') }}</td><td class="num">{{ $n($eb['grid_kwh'], 0) }} kWh</td></tr>
            @if ($eb['solar_generated_kwh'] > 0)
                <tr><td>{{ $t('emissions.solar_generated') }}</td><td class="num">{{ $n($eb['solar_generated_kwh'], 0) }} kWh</td></tr>
                <tr><td>{{ $t('emissions.solar_self') }}</td><td class="num">{{ $n($eb['solar_self_consumed_kwh'], 0) }} kWh</td></tr>
                <tr><td>{{ $t('emissions.grid_export') }}</td><td class="num">{{ $n($eb['grid_export_kwh'], 0) }} kWh</td></tr>
            @endif
            <tr class="sub"><td>{{ $t('emissions.total_consumption') }}</td><td class="num">{{ $n($eb['consumption_kwh'], 0) }} kWh</td></tr>
            @foreach ($eb['certificates'] as $cert)
                <tr><td>{{ $t('emissions.certificates') }} · {{ $cert['type'] ?? '—' }}@if (! empty($cert['reference'])) <span class="muted small">({{ $cert['reference'] }})</span>@endif</td><td class="num">{{ $n($cert['kwh'], 0) }} kWh</td></tr>
            @endforeach
            <tr class="sub"><td>{{ $t('emissions.renewable_share') }}</td><td class="num">{{ $pct($eb['renewable_share']) }}</td></tr>
            <tr><td>{{ $t('emissions.grid_factor') }}</td><td class="num">{{ $n($eb['grid_factor'], 4) }} kgCO₂e/kWh</td></tr>
            @if ($eb['residual_mix_factor'] !== null)
                <tr><td>{{ $tr ? 'Kalıntı karışım faktörü (piyasa bazlı)' : 'Residual mix factor (market-based)' }}</td><td class="num">{{ $n($eb['residual_mix_factor'], 4) }} kgCO₂e/kWh</td></tr>
            @endif
        </tbody>
    </table>
    </div>
@endif

<h3><span class="no">4.6</span>{{ $t('emissions.intensity_title') }}</h3>
<table class="data avoid-break">
    <thead><tr><th>{{ $t('emissions.indicator') }}</th><th class="num">{{ $t('emissions.current') }}</th><th>{{ $tr ? 'Birim' : 'Unit' }}</th></tr></thead>
    <tbody>
        <tr>
            <td>{{ $t('emissions.intensity_revenue') }}</td>
            <td class="num strong">{{ $n($doc['intensity']['revenue'], 3) }}</td>
            <td>{{ $t('emissions.intensity_revenue_unit') }}</td>
        </tr>
        <tr>
            <td>{{ $t('emissions.intensity_employee') }}</td>
            <td class="num strong">{{ $n($doc['intensity']['employee'], 3) }}</td>
            <td>{{ $t('emissions.intensity_employee_unit') }}</td>
        </tr>
        @foreach ($doc['intensity']['custom'] as $m)
            <tr>
                <td>{{ $m['name'] }} <span class="muted small">({{ $t('emissions.denominator') }}: {{ $n($m['value'], 0) }} {{ $m['unit'] }})</span></td>
                <td class="num strong">{{ $n($m['intensity'], 4) }}</td>
                <td>tCO₂e / {{ $m['unit'] ?: '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@if ($doc['intensity']['revenue'] === null || $doc['intensity']['employee'] === null)
    <p class="small muted" style="margin-top:4pt">{{ $t('emissions.intensity_missing') }}</p>
@endif

@if ($previous)
    <div class="avoid-break">
    <h3><span class="no">4.7</span>{{ $t('emissions.changes_title') }}</h3>
    @if (count($doc['changes']))
        <p class="small muted">{{ $t('emissions.changes_intro') }}</p>
        <table class="data">
            <thead><tr><th style="width:7%">{{ $t('emissions.code') }}</th><th style="width:51%">ISO 14064-1:2018</th><th class="num" style="width:14%;text-transform:none">{{ $previous['year'] }} tCO₂e</th><th class="num" style="width:14%;text-transform:none">{{ $periodShort }} tCO₂e</th><th class="num" style="width:14%">{{ $t('emissions.change') }}</th></tr></thead>
            <tbody>
                @foreach ($doc['changes'] as $c)
                    <tr>
                        <td>{{ $c['code'] }}</td>
                        <td>{{ $isoLabel($c['code']) }}</td>
                        <td class="num">{{ $n($c['previous']) }}</td>
                        <td class="num">{{ $n($c['current']) }}</td>
                        <td class="num strong {{ $c['current'] > $c['previous'] ? 'up' : 'down' }}">{{ $c['change'] !== null ? $signed($c['change']) : '+∞' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
        @if (filled($doc['settings']['change_explanation'] ?? null))
            <div class="callout info avoid-break"><span class="strong">{{ $t('emissions.change_explanation') }}:</span> {!! nl2br(e($doc['settings']['change_explanation'])) !!}</div>
        @else
            <div class="callout warn avoid-break">{{ $t('emissions.change_missing') }}</div>
        @endif
    @else
        <p class="muted">{{ $t('emissions.changes_none') }}</p>
    </div>
    @endif
@endif

{{-- ============================ 5. INVENTORY ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">05</div><h2>{{ $t('inventory.title') }}</h2></div>
<p class="muted">{{ $t('inventory.intro') }}</p>

<table class="data">
    <thead>
        <tr>
            <th style="width:6%">{{ $t('emissions.code') }}</th>
            <th style="width:30%">{{ $t('inventory.source') }}</th>
            <th class="num">{{ $t('inventory.activity') }}</th>
            <th class="num">{{ $t('inventory.factor') }}<br><span style="text-transform:none">kgCO₂e/{{ $tr ? 'birim' : 'unit' }}</span></th>
            <th style="width:12%">{{ $t('inventory.factor_source') }}</th>
            <th class="center">{{ $t('inventory.dq') }}</th>
            <th class="center">{{ $t('inventory.evidence') }}</th>
            <th class="num">{{ $t('inventory.emission') }}<br><span style="text-transform:none">tCO₂e</span></th>
            <th class="num">{{ $t('share') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($doc['byIso']->sortKeys() as $group => $rows)
            <tr class="group"><td colspan="9"><span class="dot" style="background:{{ $groupColor($group) }}"></span>{{ $t('emissions.iso.'.$group) }} · {{ $scopeName(min($group, 3)) }}</td></tr>
            @foreach ($rows as $row)
                <tr>
                    <td class="muted">{{ $row['iso'] }}</td>
                    <td>{{ $row['name'] }}@if ($row['facility'])<br><span class="small muted">{{ $row['facility'] }}</span>@endif</td>
                    <td class="num">{{ $n($row['amount'], 2) }} {{ $row['unit'] }}</td>
                    <td class="num">{{ $n($row['factor'], 4) }}</td>
                    <td class="small">{{ $row['factor_source'] ?: $t('inventory.manual') }}@if ($row['factor_year'] && ! str_contains((string) $row['factor_source'], (string) $row['factor_year'])) ({{ $row['factor_year'] }})@endif</td>
                    <td class="center">{{ $row['dq'] }}</td>
                    <td class="center">{{ $row['documented'] ? '✓' : '—' }}</td>
                    <td class="num strong">{{ $n($row['t'], 3) }}</td>
                    <td class="num">{{ $pct($row['share']) }}</td>
                </tr>
            @endforeach
            <tr class="sub">
                <td colspan="7">{{ $t('inventory.subtotal') }} · {{ $tr ? 'Kategori' : 'Category' }} {{ $group }}</td>
                <td class="num">{{ $n($doc['iso'][$group], 3) }}</td>
                <td class="num">{{ $pct($total > 0 ? $doc['iso'][$group] / $total * 100 : 0) }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td colspan="7">{{ $t('total') }}</td>
            <td class="num">{{ $n($total, 3) }}</td>
            <td class="num">{{ $pct(100, 0) }}</td>
        </tr>
    </tbody>
</table>
<p class="small muted" style="margin-top:6pt">{{ $t('inventory.legend') }}</p>

{{-- ============================ 6. METHODOLOGY ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">06</div><h2>{{ $t('method.title') }}</h2></div>
<h4 style="margin-top:0">{{ $t('method.approach') }}</h4>
<p>{{ $t('method.approach_text') }}</p>
<div class="formula">{{ $t('method.formula') }}</div>

@if ($top)
    <p class="small"><span class="strong">{{ $t('method.example') }}:</span>
        {{ $top['name'] }} — {{ $n($top['amount'], 2) }} {{ $top['unit'] }} × {{ $n($top['factor'], 4) }} kgCO₂e/{{ $top['unit'] }} ÷ 1.000 = <span class="strong">{{ $n($top['t'], 3) }} tCO₂e</span>
    </p>
@endif
@if ($doc['rows']->contains(fn ($r) => $r['iso'] === '1.4'))
    <div class="formula">{{ $t('method.refrigerant_formula') }}</div>
@endif

<h3><span class="no">6.1</span>{{ $t('method.factors_title') }}</h3>
<table class="data">
    <thead><tr><th style="width:30%">{{ $t('inventory.source') }}</th><th class="num" style="width:18%">{{ $t('method.factor_value') }}</th><th style="width:38%">{{ $t('method.reference') }}</th><th class="center" style="width:5%">{{ $t('inventory.dq') }}</th><th class="num" style="width:9%">{{ $t('method.q_factor') }}</th></tr></thead>
    <tbody>
        @foreach ($doc['factors'] as $f)
            <tr>
                <td>{{ $f['name'] }}</td>
                <td class="num">{{ $n($f['factor'], 4) }} kgCO₂e/{{ $f['unit'] }}</td>
                <td class="small">{{ $f['source'] ?: $t('inventory.manual') }}@if ($f['year'] && ! str_contains((string) $f['source'], (string) $f['year'])) · {{ $f['year'] }}@endif @if ($f['document'])<br><span class="muted">{{ $f['document'] }}</span>@endif</td>
                <td class="center">{{ $f['dq'] }}</td>
                <td class="num">{{ $n($f['u'], 0) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h3><span class="no">6.2</span>{{ $t('method.quality_title') }}</h3>
<table class="data avoid-break">
    <thead><tr><th style="width:50%">{{ $t('method.dq_level') }}</th><th class="num">{{ $t('method.emission_share') }}</th><th style="width:28%"></th></tr></thead>
    <tbody>
        @foreach ($q['dq'] as $level => $share)
            <tr>
                <td>{{ $t('method.dq.'.$level) }}</td>
                <td class="num">{{ $pct($share) }}</td>
                <td style="vertical-align:middle">{!! $bar($share, ['#059669', '#059669', '#0284C7', '#D97706'][$level]) !!}</td>
            </tr>
        @endforeach
        <tr class="sub">
            <td>{{ $t('method.documented') }}</td>
            <td class="num">{{ $pct($q['documented']) }}</td>
            <td style="vertical-align:middle">{!! $bar($q['documented'], '#0f172a') !!}</td>
        </tr>
    </tbody>
</table>

<div class="callout {{ ['low' => '', 'medium' => 'warn', 'high' => 'bad'][$q['uncertainty']] }} avoid-break">
    <span class="strong">{{ $t('method.uncertainty') }}: {{ $t('method.uncertainty_levels.'.$q['uncertainty']) }}.</span>
    {{ $t('method.uncertainty_text.'.$q['uncertainty']) }}
</div>

@php
    $unc = $doc['uncertainty'];
    $variance = collect($unc['rows'])->sum(fn ($r) => ($r['t'] * $r['combined_u']) ** 2);
    $uRows = collect($unc['rows'])->map(fn ($r) => $r + ['contribution' => $variance > 0 ? ($r['t'] * $r['combined_u']) ** 2 / $variance * 100 : 0]);
    $uClass = ['high' => '', 'good' => '', 'fair' => 'warn', 'poor' => 'bad'][$unc['level']];
@endphp
<h3><span class="no">6.3</span>{{ $t('method.q_title') }}</h3>
<p class="small muted">{{ $t('method.q_intro') }}</p>
<table class="data">
    <thead><tr><th style="width:6%">{{ $t('emissions.code') }}</th><th style="width:34%">{{ $t('inventory.source') }}</th><th class="num" style="text-transform:none">tCO₂e</th><th class="num">{{ $t('method.q_activity') }}</th><th class="num">{{ $t('method.q_factor') }}</th><th class="num">{{ $t('method.q_combined') }}</th><th class="num">{{ $t('method.q_contribution') }}</th></tr></thead>
    <tbody>
        @foreach ($uRows as $r)
            <tr>
                <td class="muted">{{ $r['iso'] }}</td>
                <td>{{ $r['name'] }}</td>
                <td class="num">{{ $n($r['t'], 3) }}</td>
                <td class="num">{{ $n($r['activity_u'], 1) }}</td>
                <td class="num">{{ $n($r['factor_u'], 1) }}</td>
                <td class="num strong">{{ $n($r['combined_u'], 1) }}</td>
                <td class="num">{{ $pct($r['contribution']) }}</td>
            </tr>
        @endforeach
        @foreach (['direct' => 'q_direct', 'indirect' => 'q_indirect', 'total' => 'q_total'] as $key => $label)
            <tr class="{{ $key === 'total' ? 'total' : 'sub' }}">
                <td colspan="2">{{ $t('method.'.$label) }}</td>
                <td class="num">{{ $n($unc[$key]['t'], 3) }}</td>
                <td></td><td></td>
                <td class="num">±{{ $pct($unc[$key]['u']) }}</td>
                <td></td>
            </tr>
        @endforeach
    </tbody>
</table>
<div class="callout {{ $uClass }} avoid-break">
    <span class="strong">{{ $t('method.q_total') }}: ±{{ $pct($unc['total']['u']) }} · {{ $t('method.q_levels.'.$unc['level']) }}.</span>
    {{ $t('method.q_text.'.$unc['level']) }}
</div>
<p class="small muted">{{ $t('method.q_note') }}</p>

@php
    $improvements = [];
    $topU = $uRows->sortByDesc('contribution')->take(2)->pluck('name')->implode(', ');
    if ($unc['total']['u'] > 5 && $topU) $improvements[] = $t('method.imp_uncertainty', ['names' => $topU]);
    if ($q['undocumented_count'] > 0) $improvements[] = $t('method.imp_docs', ['count' => $q['undocumented_count']]);
    if ($q['dq'][3] > 0) $improvements[] = $t('method.imp_dq');
    if ($totals[3] <= 0 || collect($doc['scope3']['categories'])->filter()->count() < 3) $improvements[] = $t('method.imp_scope3');
    if (! $target) $improvements[] = $t('method.imp_base');
@endphp
@if ($improvements)
    <h4>{{ $t('method.improvements') }}</h4>
    <ul class="list">
        @foreach ($improvements as $item)<li>{{ $item }}</li>@endforeach
    </ul>
@endif

{{-- ============================ 7. TARGETS ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">07</div><h2>{{ $t('targets.title') }}</h2></div>
<h4 style="margin-top:0">{{ $t('targets.esrs') }}</h4>
@if ($target)
    <table class="kv">
        <tr><td class="k">{{ $t('targets.base_year') }}</td><td>{{ $target['base_year'] }}</td></tr>
        <tr><td class="k">{{ $t('targets.base_emissions') }}</td><td>{{ $target['base_total'] !== null ? $n($target['base_total']).' tCO₂e' : $t('not_available') }}</td></tr>
        <tr><td class="k">{{ $t('targets.goal') }}</td><td>{{ $pct($target['goal'], 0) }}@if ($target['target_year']) · {{ $target['target_year'] }}@endif</td></tr>
        <tr><td class="k">{{ $t('targets.target_emissions') }}</td><td>{{ $target['target_total'] !== null ? $n($target['target_total']).' tCO₂e' : '—' }}</td></tr>
        <tr><td class="k">{{ $t('targets.achieved') }}</td><td>{{ $pct($target['achieved']) }}</td></tr>
        <tr>
            <td class="k">{{ $t('targets.progress') }}</td>
            <td>
                @if ($target['progress'] !== null)
                    <table><tr><td style="width:70%;vertical-align:middle">{!! $bar($target['progress'], '#059669') !!}</td><td class="num strong">{{ $pct($target['progress'], 0) }}</td></tr></table>
                @else
                    —
                @endif
            </td>
        </tr>
    </table>
    <p class="small muted" style="margin-top:5pt">{{ $t('targets.scope_note') }}</p>
@else
    <div class="callout warn">{{ $t('targets.no_target') }}</div>
@endif

@php
    $trend = collect([$base, $previous])->filter()->unique('year')->sortBy('year')->values()
        ->push(['year' => $periodShort, 'scopes' => $totals, 'total' => $total]);
    $trendMax = max(1e-9, $trend->max('total'));
@endphp
@if ($trend->count() > 1)
    <h3>{{ $t('targets.trend') }}</h3>
    <table class="data avoid-break">
        <thead><tr><th style="width:14%">{{ $tr ? 'Yıl' : 'Year' }}</th><th style="width:52%"></th><th class="num">{{ $scopeName(1) }}</th><th class="num">{{ $scopeName(2) }}</th><th class="num">{{ $scopeName(3) }}</th><th class="num">{{ $t('total') }}</th></tr></thead>
        <tbody>
            @foreach ($trend as $point)
                <tr>
                    <td class="strong">{{ $point['year'] }}</td>
                    <td style="vertical-align:middle">
                        <div style="width:{{ round($point['total'] / $trendMax * 100, 1) }}%;height:9pt">
                            @foreach ([1, 2, 3] as $s)
                                @php $w = $point['total'] > 0 ? $point['scopes'][$s] / $point['total'] * 100 : 0; @endphp
                                @if ($w > 0)<div style="float:left;width:{{ round($w, 2) }}%;height:9pt;background:{{ $colors[$s] }}"></div>@endif
                            @endforeach
                        </div>
                    </td>
                    @foreach ([1, 2, 3] as $s)<td class="num">{{ $n($point['scopes'][$s], 1) }}</td>@endforeach
                    <td class="num strong">{{ $n($point['total'], 1) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

{{-- ============================ 8. VERIFICATION ============================ --}}
<div class="section-head" style="margin-top:24pt"><div class="no">08</div><h2>{{ $t('verification.title') }}</h2></div>
<table class="kv">
    <tr><td class="k">{{ $t('verification.status') }}</td><td class="strong">{{ $t('status.'.$status) }}</td></tr>
    <tr><td class="k">{{ $t('verification.standard') }}</td><td>{{ $t('verification.standard_text') }}</td></tr>
    @if ($v['verifier'])<tr><td class="k">{{ $t('verification.verifier') }}</td><td>{{ $v['verifier'] }}</td></tr>@endif
    @if ($v['assigned_at'])<tr><td class="k">{{ $t('verification.assigned') }}</td><td>{{ $date($v['assigned_at']) }}</td></tr>@endif
    @if ($v['verified_at'])<tr><td class="k">{{ $t('verification.date') }}</td><td>{{ $date($v['verified_at']) }}</td></tr>@endif
    @if ($v['type'])<tr><td class="k">{{ $t('verification.type') }}</td><td>{{ __('report.verification.types.'.$v['type'], [], $lang) }}@if ($v['site_visit'] && $v['type'] !== 'site_visit') · {{ $t('verification.types.site_visit') }}@endif</td></tr>@endif
</table>

<div class="callout {{ $verified ? '' : ($status === 'rejected' ? 'bad' : 'warn') }} avoid-break">
    {{ $t($verified ? 'verification.opinion_approved' : ($status === 'rejected' ? 'verification.opinion_rejected' : 'verification.opinion_pending')) }}
    @if ($v['notes'])
        <div style="margin-top:5pt"><span class="strong">{{ $t('verification.notes') }}:</span> “{{ $v['notes'] }}”</div>
    @endif
</div>

<p class="small muted">{{ $t('verification.accreditation') }}</p>
<p class="small muted">{{ $t('verification.cbam') }}</p>

<div class="avoid-break" style="margin-top:12pt">
    <h4>{{ $t('verification.management') }}</h4>
    <p>{{ $t('verification.management_text', ['company' => $company->name]) }}</p>
    <table style="margin-top:6pt">
        <tr>
            <td style="width:50%;padding-right:8pt"><div class="sign-box"><div class="small muted">{{ $t('verification.signature') }}</div></div></td>
            <td style="width:50%;padding-left:8pt">
                <div class="sign-box">
                    <div class="small muted">{{ $t('verification.name_title') }}</div>
                    <div class="small muted" style="margin-top:28pt">{{ $t('verification.date_label') }}</div>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="avoid-break" style="margin-top:14pt">
    <h4>{{ $t('verification.digital') }}</h4>
    <table>
        <tr>
            @if ($qrCode)<td style="width:70pt"><img src="{{ $qrCode }}" style="width:62pt;height:62pt" alt=""></td>@endif
            <td style="vertical-align:middle">
                <p class="small">{{ $t('verification.digital_text') }}</p>
                <p class="small strong" style="color:#047857">{{ $verifyUrl }}</p>
            </td>
        </tr>
    </table>
</div>

{{-- ============================ ANNEXES ============================ --}}
<div class="page-break"></div>
<div class="section-head"><div class="no">{{ $tr ? 'EK' : 'ANNEX' }} A</div><h2>{{ $t('annex_a.title') }}</h2></div>
<p class="muted">{{ $t('annex_a.intro') }}</p>
<table class="data">
    <thead><tr><th style="width:30%">{{ $t('annex_a.framework') }}</th><th>{{ $t('annex_a.requirement') }}</th><th class="num" style="width:12%">{{ $t('annex_a.section') }}</th></tr></thead>
    <tbody>
        @foreach (__('report.annex_a.rows', [], $lang) as [$fw, $req, $sec])
            <tr><td class="strong">{{ $fw }}</td><td>{{ $req }}</td><td class="num">{{ $sec }}</td></tr>
        @endforeach
    </tbody>
</table>

<div class="section-head" style="margin-top:24pt"><div class="no">{{ $tr ? 'EK' : 'ANNEX' }} B</div><h2>{{ $t('annex_b.title') }}</h2></div>
<table class="data">
    <tbody>
        @foreach (__('report.annex_b.terms', [], $lang) as [$term, $definition])
            <tr><td class="strong" style="width:22%">{{ $term }}</td><td>{{ $definition }}</td></tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
