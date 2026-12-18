<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseAuthService
{
    public function signUp(string $name, string $email, string $password, string $redirect): Response
    {
        return $this->client()->post($this->url().'/auth/v1/signup?redirect_to='.urlencode($redirect), [
            'email' => $email, 'password' => $password, 'data' => ['name' => $name],
        ]);
    }

    public function signIn(string $email, string $password): Response
    {
        return $this->client()->post($this->url().'/auth/v1/token?grant_type=password', [
            'email' => $email, 'password' => $password,
        ]);
    }

    public function refresh(string $refreshToken): Response
    {
        return $this->client()->post($this->url().'/auth/v1/token?grant_type=refresh_token', [
            'refresh_token' => $refreshToken,
        ]);
    }

    public function resend(string $email, string $redirect): Response
    {
        return $this->client()->post($this->url().'/auth/v1/resend?redirect_to='.urlencode($redirect), [
            'type' => 'signup', 'email' => $email,
        ]);
    }

    public function user(string $token): Response
    {
        return $this->client()->withToken($token)->get($this->url().'/auth/v1/user');
    }

    public function updateUser(string $token, array $attributes): Response
    {
        return $this->client()->withToken($token)->put($this->url().'/auth/v1/user', $attributes);
    }

    public function deleteUser(string $id): Response
    {
        $key = config('services.supabase.service_role_key');
        if (! filled($key)) {
            throw new RuntimeException('Supabase service role key is not configured.');
        }

        return Http::acceptJson()->withHeaders(['apikey' => $key])->withToken($key)->timeout(15)
            ->delete($this->url().'/auth/v1/admin/users/'.$id);
    }

    public function logout(string $token): void
    {
        $this->client()->withToken($token)->post($this->url().'/auth/v1/logout');
    }

    private function client(): PendingRequest
    {
        $key = config('services.supabase.key');
        if (! filled($key)) {
            throw new RuntimeException('Supabase Auth is not configured.');
        }

        return Http::acceptJson()
            ->asJson()
            ->withHeaders([
                'apikey' => $key,
                'Authorization' => 'Bearer '.$key,
            ])
            ->connectTimeout(5)
            ->timeout(15);
    }

    private function url(): string
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        if ($url === '') {
            throw new RuntimeException('Supabase Auth is not configured.');
        }

        return $url;
    }
}
