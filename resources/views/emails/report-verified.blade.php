@component('mail::message')
# Raporunuz doğrulandı

Sayın {{ $report->company->name }} yetkilisi,

**{{ $report->report_code }}** kodlu karbon ayak izi raporunuz bağımsız doğrulayıcı tarafından onaylanmıştır.

@component('mail::table')
| | |
|:--|--:|
| Dönem | {{ $report->report_type_display }} · {{ $report->year }} |
| Toplam emisyon | {{ tco2($report->total_emission) }} tCO₂e |
| Kapsam 1 / 2 / 3 | {{ tco2($report->total_scope1) }} / {{ tco2($report->total_scope2) }} / {{ tco2($report->total_scope3) }} t |
| Doğrulayıcı | {{ $report->verification?->verifier?->name ?? '—' }} |
| Onay tarihi | {{ $report->verified_at?->format('d.m.Y H:i') ?? '—' }} |
@endcomponent

@component('mail::button', ['url' => route('company.reports.show', $report)])
Raporu Görüntüle
@endcomponent

@component('mail::panel')
Paydaşlarınız raporun geçerliliğini aşağıdaki adresten kontrol edebilir:<br>
{{ route('public.verify.code', $report->report_code) }}
@endcomponent

Teşekkürler,<br>
{{ config('app.name') }}
@endcomponent
