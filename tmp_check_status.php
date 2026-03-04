<?php
$sock = @fsockopen('127.0.0.1', 7171, $errno, $errstr, 1);
if ($sock) {
    echo "Socket connected.\n";
    $info = chr(6) . chr(0) . chr(255) . chr(255) . 'info';
    fwrite($sock, $info);
    $data = '';
    while (!feof($sock)) {
        $data .= fgets($sock, 1024);
    }
    fclose($sock);
    echo "Data received:\n";
    echo $data . "\n";
} else {
    echo "Socket failed: $errstr ($errno)\n";
}
?>