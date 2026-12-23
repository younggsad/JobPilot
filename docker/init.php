<?php

umask(0077);
foreach (['password', 'key'] as $name) {
    $path = "/runtime/$name";
    if (! is_file($path)) {
        file_put_contents($path, bin2hex(random_bytes(32)));
    }
}

$password = trim(file_get_contents('/runtime/password'));
$key = base64_encode(hex2bin(trim(file_get_contents('/runtime/key'))));
file_put_contents('/runtime/app.env', file_get_contents(__DIR__.'/app.env.example')
    ."\nAPP_KEY=base64:$key\nDB_PASSWORD=$password\n");
