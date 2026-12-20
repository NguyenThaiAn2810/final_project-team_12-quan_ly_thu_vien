<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/final-api/app/common/db.php';
$pdo=db();
if(!$pdo->query("SHOW COLUMNS FROM users LIKE 'auth_version'")->fetch()) {
    $pdo->exec('ALTER TABLE users ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER status');
    echo "Added users.auth_version; existing account data preserved.\n";
} else echo "users.auth_version already exists; no changes.\n";
