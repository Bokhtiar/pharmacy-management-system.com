<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Admin User
    |--------------------------------------------------------------------------
    |
    | Used only by the database seeder to create the first admin account. An
    | existing account with the same email address is never changed.
    |
    */

    'admin' => [
        'full_name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'phone' => env('ADMIN_PHONE'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Backups
    |--------------------------------------------------------------------------
    |
    | The filesystem disk (config/filesystems.php) and folder that backups are
    | saved to. Use a cloud disk to keep copies outside this computer. The disk
    | must be private, because a backup holds all customer data.
    |
    */

    'backup' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'folder' => env('BACKUP_FOLDER', 'backups'),
    ],

];
