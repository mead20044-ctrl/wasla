<?php
/**
 * Loads settings from the .env file in the project root.
 * Usage: env('DB_HOST', 'localhost')
 */

function loadEnv($path)
{
    if (!is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // skip comments and invalid lines
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // strip surrounding quotes
        if (
            strlen($value) >= 2 &&
            ($value[0] === '"' || $value[0] === "'") &&
            substr($value, -1) === $value[0]
        ) {
            $value = substr($value, 1, -1);
        }

        $_ENV[$key] = $value;
    }
}

function env($key, $default = null)
{
    if (array_key_exists($key, $_ENV) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }

    return $default;
}

/**
 * The secret used to sign login tokens.
 * We refuse to run without a strong secret.
 */
function jwtSecret()
{
    $secret = env('JWT_SECRET');

    if (empty($secret) || strlen($secret) < 32) {
        http_response_code(500);
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(["message" => "إعدادات الخادم ناقصة: JWT_SECRET غير موجود أو قصير"]);
        exit();
    }

    return $secret;
}

loadEnv(__DIR__ . '/../.env');