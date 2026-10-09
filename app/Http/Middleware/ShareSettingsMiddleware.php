<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Setting;
use Illuminate\Support\Facades\View;

class ShareSettingsMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Site ayarlarını tüm view'lara paylaş
        View::share('siteName', Setting::get('site_name', 'CarbonFP'));
        View::share('siteLogo', Setting::get('site_logo', ''));
        View::share('siteTagline', Setting::get('site_tagline', 'Karbon Ayak İzi Yönetim Sistemi'));
        View::share('siteContact', [
            'email' => Setting::get('company_email', 'info@carbonfp.com'),
            'phone' => Setting::get('company_phone', ''),
            'address' => Setting::get('company_address', ''),
        ]);
        
        return $next($request);
    }
}
