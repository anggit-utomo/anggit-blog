<?php

declare(strict_types=1);

use Marko\Testing\Http\TestClient;
use Marko\Testing\TestApplication;

function adminClient(): TestClient
{
    $application = TestApplication::boot(dirname(__DIR__));

    return (new TestClient($application))->withHeader('X-Inertia', 'true');
}

it('renders the admin sign-in page without requiring authentication', function (): void {
    adminClient()
        ->get('/admin/login')
        ->assertOk()
        ->assertJsonPath('component', 'Admin/SignIn');
});

it('supports the documented admin sign-in URL', function (): void {
    adminClient()
        ->get('/admin/sign-in')
        ->assertOk()
        ->assertJsonPath('component', 'Admin/SignIn');
});

it('redirects unauthenticated visitors from the admin dashboard to sign in', function (): void {
    adminClient()
        ->get('/admin')
        ->assertRedirect('/admin/login');
});

it('protects the posts list from unauthenticated visitors', function (): void {
    adminClient()
        ->get('/admin/posts')
        ->assertRedirect('/admin/login');
});
