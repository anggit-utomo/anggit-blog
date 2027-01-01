<?php

declare(strict_types=1);

test('docker-compose.prod.yaml defines the vps1 production stack without excluded services', function (): void {
    $path = dirname(__DIR__) . '/docker-compose.prod.yaml';
    expect(is_file($path))->toBeTrue();

    $content = (string) file_get_contents($path);

    // Required services
    expect($content)
        ->toContain("  app:\n")
        ->toContain("  worker:\n")
        ->toContain("  ssr:\n")
        ->toContain("  piper:\n")
        ->toContain('container_name: anggit_blog_app')
        ->toContain('ghcr.io/anggit-utomo/anggit-blog-app:')
        ->toContain('ghcr.io/anggit-utomo/anggit-blog-ssr:')
        ->toContain('utomoapp_default')
        ->toContain('external: true')
        ->toContain('app_storage:/app/storage');

    // Must not bundle postgres, redis, traefik, or mailpit
    expect($content)
        ->not->toContain("  postgres:\n")
        ->not->toContain("  redis:\n")
        ->not->toContain("  traefik:\n")
        ->not->toContain("  mailpit:\n")
        ->not->toContain('DB_HOST: postgres');

    // Piper must declare a healthcheck since app and worker depend on it being healthy
    expect($content)->toContain('127.0.0.1');
});

test('deploy workflow builds and pushes app and ssr images to GHCR and documents ssh deploy', function (): void {
    $path = dirname(__DIR__) . '/.github/workflows/deploy.yml';
    expect(is_file($path))->toBeTrue();

    $content = (string) file_get_contents($path);

    expect($content)
        ->toContain('ghcr.io')
        ->toContain('anggit-utomo/anggit-blog-app')
        ->toContain('anggit-utomo/anggit-blog-ssr')
        ->toContain('target: app')
        ->toContain('target: ssr')
        ->toContain('docker-compose.prod.yaml')
        ->toContain('VPS_HOST')
        ->toContain('VPS_USER')
        ->toContain('VPS_SSH_KEY');
});

test('vps1 deployment doc includes the utomo_caddy site block', function (): void {
    $path = dirname(__DIR__) . '/docs/deployment/vps1.md';
    expect(is_file($path))->toBeTrue();

    $content = (string) file_get_contents($path);

    expect($content)
        ->toContain('pucukpisang.my.id')
        ->toContain('reverse_proxy anggit_blog_app:8080')
        ->toContain('utomo_caddy')
        ->toContain('utomoapp_default')
        ->toContain('docker-compose.prod.yaml');
});
