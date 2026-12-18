<?php

use Tests\TestCase;

pest()->extend(TestCase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

function configureSupabaseAuthForTests(): void
{
    config([
        'services.supabase.url' => 'https://supabase.test',
        'services.supabase.key' => 'test-publishable-key',
        'services.supabase.service_role_key' => 'test-service-role-key',
    ]);
}
