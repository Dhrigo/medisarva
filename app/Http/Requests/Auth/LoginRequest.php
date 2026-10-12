<?php

namespace App\Http\Requests\Auth;

use App\Services\LicenseService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();
        $login_name = filter_var($this->input('login'), FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $this->merge([
            $login_name => $this->input('login'),
        ]);

        if (! Auth::attempt($this->only($login_name, 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // Cek license setelah login berhasil
        $this->checkLicense();
    }

    /**
     * Check license validity after successful authentication
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function checkLicense(): void
    {
        $licenseCheck = LicenseService::checkLicense();

        Log::info('Login - License Check Result', [
            'valid' => $licenseCheck['valid'],
            'status' => $licenseCheck['status'] ?? 'unknown',
            'message' => $licenseCheck['message'] ?? 'no message',
        ]);

        // Jika license tidak valid
        if (! $licenseCheck['valid']) {
            $user = Auth::user();

            Log::info('Login - License Invalid, checking user role', [
                'user_id' => $user->id,
                'user_name' => $user->name,
            ]);

            // Cek apakah user bisa renew license
            $canRenew = LicenseService::canRenewLicense($user);

            Log::info('Login - Can Renew License?', [
                'user_id' => $user->id,
                'can_renew' => $canRenew,
            ]);

            // LOGOUT user terlebih dahulu (tidak jadi login)
            Auth::logout();

            if ($canRenew) {
                // Admin/Manajemen: simpan info di session untuk ditampilkan di renewal page
                Log::info('Login - User can renew, logout and redirect to renewal', [
                    'user_id' => $user->id,
                ]);

                session([
                    'license_invalid' => true,
                    'license_status' => $licenseCheck['status'],
                    'license_message' => $licenseCheck['message'],
                    'license_data' => $licenseCheck['license_data'] ?? null,
                    'can_renew_license' => true,
                    'attempted_user_id' => $user->id, // Simpan user ID untuk tracking
                ]);

                // Throw exception dengan pesan khusus yang akan di-handle di controller
                throw ValidationException::withMessages([
                    'license_renewal_required' => 'redirect_to_renewal',
                ]);
            }

            // User biasa tidak bisa login jika license invalid
            Log::warning('Login - User cannot renew, blocking login', [
                'user_id' => $user->id,
            ]);

            throw ValidationException::withMessages([
                'login' => 'License tidak valid. Silakan hubungi administrator untuk memperbaharui license.',
            ]);
        }

        // Jika ada warning (license akan expired), simpan di session
        if (isset($licenseCheck['warning']) && $licenseCheck['warning']) {
            session(['license_warning' => $licenseCheck['message']]);
        }
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
