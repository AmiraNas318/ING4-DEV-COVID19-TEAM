<?php

namespace App\Filament\Pages\Auth;

use App\Http\Responses\Auth\PanelRedirectLoginResponse;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login;
use Illuminate\Support\Facades\Auth;

class UnifiedLogin extends Login
{
	/**
	 * Attempt to authenticate against every guard until one succeeds, then
	 * redirect the user to the matching panel's home route.
	 */
	public function authenticate(): ?LoginResponse
	{
		try {
			$this->rateLimit(5);
		} catch (TooManyRequestsException $exception) {
			$this->getRateLimitedNotification($exception)?->send();

			return null;
		}

		$data = $this->form->getState();
		$credentials = $this->getCredentialsFromFormData($data);
		$remember = (bool) ($data['remember'] ?? false);

		foreach ($this->guardPanelMap() as $guard => $panelId) {
			if (! Auth::guard($guard)->attempt($credentials, $remember)) {
				continue;
			}

			$panel = Filament::getPanel($panelId);
			$user = Auth::guard($guard)->user();

			if (($user instanceof FilamentUser) && (! $user->canAccessPanel($panel))) {
				Auth::guard($guard)->logout();

				continue;
			}

			$this->logoutOtherGuards($guard);
			session()->regenerate();

			return new PanelRedirectLoginResponse(
				$panel->getUrl() ?? url($panel->getPath() ?: '/'),
			);
		}

		$this->throwFailureValidationException();
	}

	/**
	 * @return array<string, string>
	 */
	protected function guardPanelMap(): array
	{
		return [
			'web' => 'admin',
			'medical_staff' => 'medical-assistant',
			'patients' => 'patient',
		];
	}

	protected function logoutOtherGuards(string $authenticatedGuard): void
	{
		foreach (array_keys($this->guardPanelMap()) as $guard) {
			if ($guard === $authenticatedGuard) {
				continue;
			}

			Auth::guard($guard)->logout();
		}
	}
}
