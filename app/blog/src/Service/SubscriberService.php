<?php

declare(strict_types=1);

namespace App\Blog\Service;

use Marko\Database\Connection\ConnectionInterface;
use Marko\Core\Container\ContainerInterface;
use Marko\Mail\Contracts\MailerInterface;
use Marko\Mail\Message;

final readonly class SubscriberService
{
    public function __construct(
        private ConnectionInterface $connection,
        private ContainerInterface $container,
    ) {}

    public function subscribe(string $email, string $baseUrl): bool
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
            return false;
        }
        $token = bin2hex(random_bytes(32));
        $changed = $this->connection->execute(
            'INSERT INTO "subscribers" ("email", "token", "status", "created_at") VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT ("email") DO UPDATE SET "token" = EXCLUDED."token", "status" = \'PENDING\', "updated_at" = CURRENT_TIMESTAMP
             WHERE "subscribers"."status" <> \'ACTIVE\'',
            [$email, hash('sha256', $token), 'PENDING'],
        );
        if ($changed === 0) {
            return true;
        }
        $url = rtrim($baseUrl, '/') . '/newsletter/confirm/' . $token;
        $unsubscribeUrl = rtrim($baseUrl, '/') . '/newsletter/unsubscribe/' . $token;
        $this->container->get(MailerInterface::class)->send(Message::create()
            ->to($email)
            ->subject('Confirm your subscription')
            ->text("Please confirm your subscription by visiting this link:\n\n{$url}\n\nYou can unsubscribe at any time here:\n{$unsubscribeUrl}\n\nIf you did not request this, you can ignore this email."));

        return true;
    }

    public function confirm(string $token): bool
    {
        return $this->connection->execute(
            'UPDATE "subscribers" SET "status" = \'ACTIVE\', "confirmed_at" = CURRENT_TIMESTAMP, "updated_at" = CURRENT_TIMESTAMP WHERE "token" = ? AND "status" = \'PENDING\'',
            [hash('sha256', $token)],
        ) > 0;
    }

    public function unsubscribe(string $token): bool
    {
        return $this->connection->execute(
            'UPDATE "subscribers" SET "status" = \'UNSUBSCRIBED\', "updated_at" = CURRENT_TIMESTAMP WHERE "token" = ? AND "status" = \'ACTIVE\'',
            [hash('sha256', $token)],
        ) > 0;
    }

    /** @return array{items: list<array{id:int,email:string,status:string,createdAt:string,confirmedAt:?string}>,total:int,active:int,pending:int,unsubscribed:int} */
    public function listing(string $search = ''): array
    {
        $where = '';
        $bindings = [];
        if (trim($search) !== '') {
            $where = ' WHERE "email" ILIKE ?';
            $bindings[] = '%' . trim($search) . '%';
        }
        $items = $this->connection->query(
            'SELECT "id", "email", "status", "created_at", "confirmed_at" FROM "subscribers"' . $where . ' ORDER BY "created_at" DESC',
            $bindings,
        );
        $counts = $this->connection->query('SELECT "status", COUNT(*) AS "total" FROM "subscribers" GROUP BY "status"');
        $summary = ['ACTIVE' => 0, 'PENDING' => 0, 'UNSUBSCRIBED' => 0];
        foreach ($counts as $row) $summary[(string) $row['status']] = (int) $row['total'];

        return [
            'items' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'], 'email' => (string) $row['email'], 'status' => (string) $row['status'],
                'createdAt' => (string) $row['created_at'], 'confirmedAt' => $row['confirmed_at'] === null ? null : (string) $row['confirmed_at'],
            ], $items),
            'total' => array_sum($summary), 'active' => $summary['ACTIVE'], 'pending' => $summary['PENDING'], 'unsubscribed' => $summary['UNSUBSCRIBED'],
        ];
    }

    public function remove(int $id): void
    {
        $this->connection->execute('DELETE FROM "subscribers" WHERE "id" = ?', [$id]);
    }

    public function exportCsv(): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }
        fputcsv($stream, ['Email', 'Status', 'Subscribed at', 'Confirmed at'], ',', '"', '');
        foreach ($this->listing()['items'] as $subscriber) {
            fputcsv($stream, [
                $subscriber['email'],
                $subscriber['status'],
                $subscriber['createdAt'],
                $subscriber['confirmedAt'],
            ], ',', '"', '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? '' : $csv;
    }
}
