<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public const GROUPS = [
        'auth' => 'Oturum',
        'emission' => 'Emisyon verisi',
        'report' => 'Rapor',
        'verification' => 'Doğrulama',
        'company' => 'Kurum',
        'user' => 'Kullanıcı',
        'lead' => 'Satış talebi',
        'settings' => 'Ayarlar',
    ];

    public function index(Request $request)
    {
        $activities = ActivityLog::with(['user', 'company'])
            ->when($request->filled('group') && array_key_exists($request->group, self::GROUPS),
                fn ($q) => $q->where('event', 'like', $request->group.'.%'))
            ->when($request->filled('company'), fn ($q) => $q->where('company_id', $request->integer('company')))
            ->when($request->filled('q'), fn ($q) => $q->where('description', 'like', '%'.$request->q.'%'))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $companies = Company::orderBy('name')->pluck('name', 'id');

        return view('admin.activity.index', [
            'activities' => $activities,
            'companies' => $companies,
            'groups' => self::GROUPS,
        ]);
    }
}
