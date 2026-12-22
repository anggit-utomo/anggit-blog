<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "admin_user_roles" (
    "id" SERIAL PRIMARY KEY,
    "user_id" INTEGER NOT NULL,
    "role_id" INTEGER NOT NULL
);');

        $this->execute($connection, 'CREATE UNIQUE INDEX "admin_user_roles_user_id_role_id_unique" ON "admin_user_roles" ("user_id", "role_id");');

        $this->execute($connection, 'CREATE INDEX "admin_user_roles_role_id_index" ON "admin_user_roles" ("role_id");');

        $this->execute($connection, 'ALTER TABLE "admin_user_roles" ADD CONSTRAINT "fk_admin_user_roles_user_id" FOREIGN KEY ("user_id") REFERENCES "admin_users" ("id") ON DELETE CASCADE;');

        $this->execute($connection, 'ALTER TABLE "admin_user_roles" ADD CONSTRAINT "fk_admin_user_roles_role_id" FOREIGN KEY ("role_id") REFERENCES "roles" ("id") ON DELETE CASCADE;');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "admin_user_roles";');
    }
};
