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

it('protects post creation and editing from unauthenticated visitors', function (): void {
    adminClient()
        ->get('/admin/posts/create')
        ->assertRedirect('/admin/login');

    adminClient()
        ->get('/admin/posts/1/edit')
        ->assertRedirect('/admin/login');
});

it('protects category management and trash actions from unauthenticated visitors', function (): void {
    adminClient()
        ->get('/admin/categories')
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/categories', ['name' => 'Infrastructure'])
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/categories/1/unarchive')
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/posts/1/trash')
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/posts/1/restore')
        ->assertRedirect('/admin/login');
});

it('protects comment moderation from unauthenticated visitors', function (): void {
    adminClient()
        ->get('/admin/comments')
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/comments/1/approve')
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/comments/1/reject')
        ->assertRedirect('/admin/login');
});

it('protects subscriber management and analytics from unauthenticated visitors', function (): void {
    adminClient()->get('/admin/subscribers')->assertRedirect('/admin/login');
    adminClient()->get('/admin/subscribers/export')->assertRedirect('/admin/login');
    adminClient()->post('/admin/subscribers/1/remove')->assertRedirect('/admin/login');
    adminClient()->get('/admin/analytics')->assertRedirect('/admin/login');
    adminClient()->post('/admin/posts/1/audio/regenerate')->assertRedirect('/admin/login');
});

it('protects post save actions from unauthenticated visitors', function (): void {
    adminClient()
        ->post('/admin/posts', [
            'title' => 'Private post',
            'slug' => 'private-post',
            'content' => 'Draft content',
            'status' => 'DRAFT',
        ])
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/posts/autosave', [
            'title' => 'Private post',
            'slug' => 'private-post',
            'content' => 'Draft content',
            'status' => 'DRAFT',
        ])
        ->assertRedirect('/admin/login');

    adminClient()
        ->post('/admin/posts/1', [
            'title' => 'Updated post',
            'slug' => 'updated-post',
            'content' => 'Updated content',
            'status' => 'DRAFT',
        ])
        ->assertRedirect('/admin/login');
});
