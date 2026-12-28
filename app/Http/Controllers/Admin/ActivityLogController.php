<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.activity-logs.index', [
            'logs' => ActivityLog::with('user')
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->whereAny(['action', 'description'], 'like', '%'.$request->string('q').'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$request->string('q').'%'))))
                ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
                ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }
}
