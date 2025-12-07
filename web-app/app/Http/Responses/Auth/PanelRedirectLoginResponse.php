<?php

namespace App\Http\Responses\Auth;

use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class PanelRedirectLoginResponse implements LoginResponseContract
{
    public function __construct(private readonly string $destination)
    {
    }

    public function toResponse($request): RedirectResponse | Redirector
    {
        return redirect()->intended($this->destination);
    }
}
