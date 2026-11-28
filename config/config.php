<?php

    require_once __DIR__ . '/../src/Commun/Env.php';

    return [
        'db_host'     => Env::get('DB_HOST'),
        'db_port'     => Env::get('DB_PORT', '5432'),
        'db_name'     => Env::get('DB_NAME', 'postgres'),
        'db_user'     => Env::get('DB_USER'),
        'db_password' => Env::get('DB_PASSWORD'),
        'tmdb_key'    => Env::get('TMDB_KEY'),
        'app_env'     => Env::get('APP_ENV', 'dev'),
    ];

?>