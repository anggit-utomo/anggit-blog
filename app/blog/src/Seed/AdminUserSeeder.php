<?php

declare(strict_types=1);

namespace App\Blog\Seed;

use Marko\AdminAuth\Entity\AdminUser;
use Marko\AdminAuth\Repository\AdminUserRepositoryInterface;
use Marko\Database\Seed\Seeder;
use Marko\Database\Seed\SeederInterface;
use Marko\Hashing\Contracts\HasherInterface;

#[Seeder(name: "admin-users", order: 10)]
readonly class AdminUserSeeder implements SeederInterface
{
    public function __construct(
        private AdminUserRepositoryInterface $users,
        private HasherInterface $hasher,
    ) {}

    public function run(): void
    {
        if ($this->users->findByEmail("admin@example.com") !== null) {
            return;
        }

        $user = new AdminUser();
        $user->name = "Admin";
        $user->email = "admin@example.com";
        $user->password = $this->hasher->hash("password");

        $this->users->save($user);
    }
}
