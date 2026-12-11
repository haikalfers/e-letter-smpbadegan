<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\LetterRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function redirect(Request $request)
    {
        return redirect()->route($request->user()->role === Role::Admin ? 'admin.dashboard' : 'home');
    }

    public function __invoke(Request $request)
    {
        $query = $request->user()->role === Role::Admin ? LetterRequest::query() : $request->user()->requests();

        return view('dashboard', ['counts' => $query->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')]);
    }
}
