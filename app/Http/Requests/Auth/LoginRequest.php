<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Get custom validation messages for login fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Username wajib diisi.',
            'name.string' => 'Format username tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.string' => 'Format password tidak valid.',
        ];
    }

    /**
     * Handle a failed validation attempt while preserving login form inputs.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw $this->buildValidationException($validator);
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = User::where('name', $this->input('name'))->first();

        if (! $user) {
            RateLimiter::hit($this->throttleKey());

            $this->throwWithPreservedInput([
                'name' => 'Username tidak ditemukan atau tidak sesuai.',
            ]);
        }

        if (! Hash::check($this->input('password'), $user->password)) {
            RateLimiter::hit($this->throttleKey());

            $this->throwWithPreservedInput([
                'password' => 'Password yang Anda masukkan salah.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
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

        $this->throwWithPreservedInput([
            'name' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Throw a validation exception while keeping submitted login fields in old input.
     *
     * @param  array<string, string>  $messages
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    private function throwWithPreservedInput(array $messages): never
    {
        $exception = ValidationException::withMessages($messages);

        throw $this->buildValidationException($exception->validator);
    }

    /**
     * Build a validation exception whose redirect flashes all login inputs except CSRF token.
     */
    private function buildValidationException(Validator $validator): ValidationException
    {
        $response = $this->expectsJson()
            ? null
            : redirect($this->getRedirectUrl())
                ->withInput($this->except(['_token']))
                ->withErrors($validator, $this->errorBag);

        return (new ValidationException($validator, $response))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('name')).'|'.$this->ip());
    }
}
