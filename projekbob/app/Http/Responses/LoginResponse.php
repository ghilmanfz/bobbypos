<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = auth()->user();
        
        // Check if user has kasir role using Spatie permission
        if ($user && $user->roles && $user->roles->contains('name', 'kasir')) {
            return redirect('/pos');
        }

        // Default redirect to admin panel
        return redirect()->intended(config('filament.path'));
    }
}
