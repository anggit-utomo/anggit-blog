<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "role_permissions" (
    "id" SERIAL PRIMARY KEY,
    "role_id" INTEGER NOT NULL,
    "permission_id" INTEGER NOT NULL
);');

        $this->execute($connection, 'CREATE UNIQUE INDEX "role_permissions_role_id_permission_id_unique" ON "role_permissions" ("role_id", "permission_id");');

        $this->execute($connection, 'CREATE INDEX "role_permissions_permission_id_index" ON "role_permissions" ("permission_id");');

        $this->execute($connection, 'ALTER TABLE "role_permissions" ADD CONSTRAINT "fk_role_permissions_role_id" FOREIGN KEY ("role_id") REFERENCES "roles" ("id") ON DELETE CASCADE;');

        $this->execute($connection, 'ALTER TABLE "role_permissions" ADD CONSTRAINT "fk_role_permissions_permission_id" FOREIGN KEY ("permission_id") REFERENCES "permissions" ("id") ON DELETE CASCADE;');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "role_permissions";');
    }
};
