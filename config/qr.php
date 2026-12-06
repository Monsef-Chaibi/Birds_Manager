<?php

$publicUrl = env('QR_PUBLIC_URL');

if (! is_string($publicUrl) || trim($publicUrl) === '') {
    $appUrl = env('APP_URL', 'http://localhost');
    $appHost = parse_url($appUrl, PHP_URL_HOST);

    if (in_array($appHost, ['localhost', '127.0.0.1', '::1'], true)) {
        $lanIp = gethostbyname(gethostname());
        $socket = @stream_socket_client('udp://1.1.1.1:53', $errorCode, $errorMessage, 1);

        if ($socket !== false) {
            $localAddress = stream_socket_get_name($socket, false);
            fclose($socket);
            $lanIp = explode(':', (string) $localAddress)[0];
        }

        if (! filter_var($lanIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $lanIp = '127.0.0.1';
        }

        $publicUrl = 'http://'.$lanIp.':'.env('SERVER_PORT', '8000');
    } else {
        $publicUrl = $appUrl;
    }
}

return [
    'public_url' => rtrim((string) $publicUrl, '/'),
];
