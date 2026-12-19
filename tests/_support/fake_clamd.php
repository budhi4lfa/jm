<?php

// Minimal clamd stand-in: answers PING and INSTREAM, reports FOUND when the stream contains UJI-VIRUS.
$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false), "\n";
while ($client = @stream_socket_accept($server, 60)) {
    $command = stream_get_line($client, 64, "\0");
    if ($command === 'zPING') {
        fwrite($client, "PONG\0");
    } elseif ($command === 'zINSTREAM') {
        $data = '';
        while (($size = unpack('N', stream_get_contents($client, 4))[1]) > 0) {
            $data .= stream_get_contents($client, $size);
        }
        fwrite($client, str_contains($data, 'RUSAK') ? "INSTREAM size limit exceeded. ERROR\0"
            : (str_contains($data, 'UJI-VIRUS') ? "stream: Uji.Virus FOUND\0" : "stream: OK\0"));
    }
    fclose($client);
}
