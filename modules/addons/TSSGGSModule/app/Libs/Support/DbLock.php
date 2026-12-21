<?php

namespace TSSGGSModule\App\Libs\Support;

use WHMCS\Database\Capsule;

/**
 * Names of MySQL locks (GET_LOCK / RELEASE_LOCK). A lock name is shared by every database of the MySQL server, so the
 * name gets a part of this install's database name: two WHMCS installs on one server (live and staging, shared
 * hosting) never skip each other's crons or block each other's services. A lock ends with the database connection.
 */
final class DbLock
{
    /** @param string|null $database the database name (null: the WHMCS connection's) */
    public static function name(string $name, ?string $database = null): string
    {
        static $suffix = null;
        if($database !== null)
        {
            return $name . '_' . substr(md5($database), 0, 12);
        }
        if($suffix === null)
        {
            $suffix = substr(md5((string)Capsule::connection()->getDatabaseName()), 0, 12);
        }

        return $name . '_' . $suffix;
    }
}
