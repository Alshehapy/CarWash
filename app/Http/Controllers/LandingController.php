<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\View\View;

/**
 * الصفحة العامة الأولى: تعرض الشركات النشطة وروابط الدخول والحجز.
 */
class LandingController extends Controller
{
    public function __invoke(): View
    {
        $companies = Company::query()
            ->where('status', 'active')
            ->orderBy('name_ar')
            ->get();

        return view('landing', compact('companies'));
    }
}
