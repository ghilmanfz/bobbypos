<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Outlet;
use App\Models\User;

class ExportPageController extends Controller
{
    public function index()
    {
        $outlets = Outlet::all();
        $users = User::whereHas('roles', function($query) {
            $query->whereIn('name', ['kasir', 'admin', 'super-admin']);
        })->get();
        
        return view('export.sales', compact('outlets', 'users'));
    }
}
