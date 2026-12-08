<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Package;
use App\Models\Page;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'thisWeek' => Enquiry::where('created_at', '>=', now()->startOfWeek())->count(),
            'new' => Enquiry::where('status', 'new')->count(),
            'unactioned' => Enquiry::where('status', 'new')->where('created_at', '<', now()->subDay())->count(),
            'packages' => Package::count(),
            'pages' => Page::count(),
            'hidden' => Package::where('is_published', false)->count() + Page::where('is_published', false)->count(),
            'recent' => Enquiry::latest()->take(8)->get(),
        ]);
    }
}
