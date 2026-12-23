<?php

declare(strict_types=1);

use App\Blog\Service\PageViewService;
use App\Blog\Service\SubscriberService;
use Marko\Core\Container\ContainerInterface;
use Marko\Database\Connection\ConnectionInterface;
use Marko\Mail\Contracts\MailerInterface;
use Marko\Mail\Message;

it('sends a double-opt-in email and confirms or unsubscribes using hashed tokens', function (): void {
    $storedHash = null;
    $confirmationToken = null;
    $connection = $this->createMock(ConnectionInterface::class);
    $connection->expects($this->exactly(3))
        ->method('execute')
        ->willReturnCallback(function (string $sql, array $bindings) use (&$storedHash, &$confirmationToken): int {
            if (str_starts_with($sql, 'INSERT')) {
                expect($bindings[0])->toBe('reader@example.com');
                $storedHash = $bindings[1];
                return 1;
            }
            expect($bindings[0])->toBe(hash('sha256', $confirmationToken));
            return 1;
        });
    $mailer = $this->createMock(MailerInterface::class);
    $mailer->expects($this->once())->method('send')->with($this->callback(
        static function (Message $message) use (&$confirmationToken): bool {
            preg_match('~/newsletter/confirm/([a-f0-9]{64})~', (string) $message->text, $matches);
            $confirmationToken = $matches[1] ?? null;
            return $message->to[0]->email === 'reader@example.com'
                && $confirmationToken !== null
                && str_contains((string) $message->text, '/newsletter/unsubscribe/' . $confirmationToken);
        },
    ))->willReturn(true);
    $container = $this->createMock(ContainerInterface::class);
    $container->expects($this->once())->method('get')->with(MailerInterface::class)->willReturn($mailer);

    $service = new SubscriberService($connection, $container);
    expect($service->subscribe(' Reader@Example.com ', 'http://localhost:8000'))->toBeTrue()
        ->and($storedHash)->toBe(hash('sha256', $confirmationToken));
    expect($service->confirm($confirmationToken))->toBeTrue()
        ->and($service->unsubscribe($confirmationToken))->toBeTrue();
});

it('validates subscriber emails without sending mail for invalid input', function (): void {
    $connection = $this->createMock(ConnectionInterface::class);
    $connection->expects($this->never())->method('execute');
    $container = $this->createMock(ContainerInterface::class);
    $container->expects($this->never())->method('get');

    expect((new SubscriberService($connection, $container))->subscribe('not-an-email', 'http://localhost'))->toBeFalse();
});

it('searches and summarizes subscribers and removes a selected subscriber', function (): void {
    $connection = $this->createMock(ConnectionInterface::class);
    $queryCount = 0;
    $connection->expects($this->exactly(2))
        ->method('query')
        ->willReturnCallback(function (string $sql, array $bindings) use (&$queryCount): array {
            $queryCount++;
            if ($queryCount === 1) {
                expect($sql)->toContain('ILIKE ?')
                    ->and($bindings)->toBe(['%reader%']);
                return [['id' => 5, 'email' => 'reader@example.com', 'status' => 'ACTIVE', 'created_at' => '2026-12-23', 'confirmed_at' => '2026-12-23']];
            }
            return [['status' => 'ACTIVE', 'total' => 1], ['status' => 'PENDING', 'total' => 2]];
        });
    $connection->expects($this->once())->method('execute')->with('DELETE FROM "subscribers" WHERE "id" = ?', [5])->willReturn(1);
    $service = new SubscriberService($connection, $this->createMock(ContainerInterface::class));

    $result = $service->listing('reader');
    expect($result['items'][0]['email'])->toBe('reader@example.com')
        ->and($result['active'])->toBe(1)
        ->and($result['pending'])->toBe(2)
        ->and($result['total'])->toBe(3);
    $service->remove(5);
});

it('exports subscriber email, status, and consent timestamps as CSV', function (): void {
    $connection = $this->createMock(ConnectionInterface::class);
    $connection->expects($this->exactly(2))
        ->method('query')
        ->willReturnOnConsecutiveCalls(
            [['id' => 7, 'email' => 'active@example.com', 'status' => 'ACTIVE', 'created_at' => '2026-12-20', 'confirmed_at' => '2026-12-21']],
            [['status' => 'ACTIVE', 'total' => 1]],
        );
    $csv = (new SubscriberService($connection, $this->createMock(ContainerInterface::class)))->exportCsv();

    expect($csv)->toContain('Email,Status,"Subscribed at","Confirmed at"')
        ->and($csv)->toContain('active@example.com,ACTIVE,2026-12-20,2026-12-21');
});

it('records aggregate article views and returns a clamped period summary', function (): void {
    $connection = $this->createMock(ConnectionInterface::class);
    $connection->expects($this->once())
        ->method('execute')
        ->with($this->stringContains('INSERT INTO "page_views"'), [42])
        ->willReturn(1);
    $connection->expects($this->exactly(4))
        ->method('query')
        ->willReturnOnConsecutiveCalls(
            [['total' => 12]],
            [['total' => 8]],
            [['title' => 'Example post', 'slug' => 'example-post', 'views' => 9]],
            [['view_date' => '2026-12-23', 'views' => 12]],
        );
    $service = new PageViewService($connection);

    $service->record(42);
    $result = $service->summary(365);
    expect($result['range'])->toBe('30')
        ->and($result['total'])->toBe(12)
        ->and($result['previousTotal'])->toBe(8)
        ->and($result['topPosts'][0]['slug'])->toBe('example-post')
        ->and($result['daily'][0]['views'])->toBe(12);
});
