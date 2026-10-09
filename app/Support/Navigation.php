<?php

namespace App\Support;

use App\Models\Lead;
use App\Models\Report;
use App\Models\User;
use App\Models\Verification;

class Navigation
{
    /**
     * @return array<int, array{label: ?string, items: array<int, array<string, mixed>>}>
     */
    public static function for(User $user): array
    {
        return match ($user->role) {
            'admin' => self::admin(),
            'verifier' => self::verifier($user),
            default => self::company(),
        };
    }

    protected static function admin(): array
    {
        $unassigned = Report::doesntHave('verification')->count();
        $newLeads = Lead::where('status', 'new')->count();

        return [
            ['label' => null, 'items' => [
                self::item('Genel Bakış', 'admin.dashboard', 'layout-dashboard', 'admin.dashboard'),
            ]],
            ['label' => 'Müşteriler', 'items' => [
                self::item('Kurumlar', 'admin.companies.index', 'building-2', 'admin.companies.*'),
                self::item('Kullanıcılar', 'admin.users.index', 'users', 'admin.users.*'),
                self::item('Satış Talepleri', 'admin.leads.index', 'inbox', 'admin.leads.*', $newLeads),
            ]],
            ['label' => 'Operasyon', 'items' => [
                self::item('Raporlar', 'admin.reports.index', 'file-text', 'admin.reports.*', $unassigned),
                self::item('Emisyon Faktörleri', 'admin.emission-factors.index', 'database', 'admin.emission-factors.*'),
            ]],
            ['label' => 'Sistem', 'items' => [
                self::item('Aktivite Kaydı', 'admin.activity.index', 'history', 'admin.activity.*'),
                self::item('Ayarlar', 'admin.settings.index', 'settings', 'admin.settings.*'),
            ]],
        ];
    }

    protected static function company(): array
    {
        return [
            ['label' => null, 'items' => [
                self::item('Genel Bakış', 'company.dashboard', 'layout-dashboard', 'company.dashboard'),
            ]],
            ['label' => 'Karbon Yönetimi', 'items' => [
                self::item('Emisyon Kaynakları', 'company.emissions.index', 'flame', 'company.emissions.*'),
                self::item('Envanter Ayarları', 'company.inventory.edit', 'sliders-horizontal', 'company.inventory.*'),
                self::item('Raporlar', 'company.reports.index', 'file-text', 'company.reports.*'),
            ]],
            ['label' => 'Kurum', 'items' => [
                self::item('Kurum Profili', 'company.organization.edit', 'building-2', 'company.organization.*'),
                self::item('Tesisler', 'company.facilities.index', 'factory', 'company.facilities.*'),
                self::item('Ekip', 'company.team.index', 'users', 'company.team.*'),
            ]],
        ];
    }

    protected static function verifier(User $user): array
    {
        $pending = Verification::where('status', 'pending')->where('verifier_id', $user->id)->count();

        return [
            ['label' => null, 'items' => [
                self::item('Genel Bakış', 'verifier.dashboard', 'layout-dashboard', 'verifier.dashboard'),
            ]],
            ['label' => 'Doğrulama', 'items' => [
                self::item('Doğrulamalar', 'verifier.verifications.index', 'badge-check', 'verifier.verifications.*', $pending),
            ]],
        ];
    }

    protected static function item(string $label, string $route, string $icon, string $pattern, int $badge = 0): array
    {
        return [
            'label' => $label,
            'url' => route($route),
            'icon' => $icon,
            'active' => request()->routeIs($pattern),
            'badge' => $badge,
        ];
    }
}
