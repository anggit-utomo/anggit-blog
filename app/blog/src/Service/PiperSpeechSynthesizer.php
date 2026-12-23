<?php

declare(strict_types=1);

namespace App\Blog\Service;

use Marko\Config\ConfigRepositoryInterface;
use RuntimeException;

final readonly class PiperSpeechSynthesizer implements PiperSpeechSynthesizerInterface
{
    public function __construct(private ConfigRepositoryInterface $config) {}

    public function synthesize(string $text): string
    {
        $host = $this->config->getString('piper.host');
        $port = $this->config->getInt('piper.port');
        $timeout = $this->config->getInt('piper.timeout');
        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errorCode, $error, $timeout);
        if (!is_resource($socket)) {
            throw new RuntimeException("Could not connect to Piper: {$error}");
        }
        stream_set_timeout($socket, $timeout);
        try {
            $this->writeEvent($socket, 'synthesize', [
                'text' => $text,
                'voice' => ['name' => $this->config->getString('piper.voice')],
            ]);
            $rate = 0;
            $width = 0;
            $channels = 0;
            $pcm = '';
            $audioStarted = false;
            while (!feof($socket)) {
                $event = $this->readEvent($socket);
                if ($event === null) {
                    break;
                }
                if ($event['type'] === 'audio-start') {
                    $rate = (int) ($event['data']['rate'] ?? 0);
                    $width = (int) ($event['data']['width'] ?? 0);
                    $channels = (int) ($event['data']['channels'] ?? 0);
                    $audioStarted = true;
                } elseif ($event['type'] === 'audio-chunk') {
                    $pcm .= $event['payload'];
                } elseif ($event['type'] === 'audio-stop') {
                    break;
                } elseif ($event['type'] === 'error') {
                    throw new RuntimeException('Piper reported a synthesis error.');
                }
            }
            if (!$audioStarted || $pcm === '' || $rate <= 0 || !in_array($width, [1, 2], true) || $channels <= 0) {
                throw new RuntimeException('Piper returned an invalid audio stream.');
            }
            return $this->wav($pcm, $rate, $width, $channels);
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket @param array<string, mixed> $data */
    private function writeEvent($socket, string $type, array $data): void
    {
        $json = json_encode(['type' => $type, 'data' => $data], JSON_THROW_ON_ERROR) . "\n";
        if (fwrite($socket, $json) !== strlen($json)) {
            throw new RuntimeException('Could not write a complete request to Piper.');
        }
    }

    /**
     * @param resource $socket
     * @return array{type:string,data:array<string,mixed>,payload:string}|null
     */
    private function readEvent($socket): ?array
    {
        $line = fgets($socket);
        if ($line === false) {
            return null;
        }
        $header = json_decode(trim($line), true);
        if (!is_array($header) || !is_string($header['type'] ?? null)) {
            throw new RuntimeException('Piper returned an invalid event.');
        }
        $dataLength = (int) ($header['data_length'] ?? 0);
        $payloadLength = (int) ($header['payload_length'] ?? 0);
        $data = [];
        if ($dataLength > 0) {
            $json = $this->readBytes($socket, $dataLength);
            $data = json_decode($json, true);
            if (!is_array($data)) {
                throw new RuntimeException('Piper returned invalid event data.');
            }
        }
        if (is_array($header['data'] ?? null)) {
            $data = [...$header['data'], ...$data];
        }
        return [
            'type' => $header['type'],
            'data' => $data,
            'payload' => $payloadLength > 0 ? $this->readBytes($socket, $payloadLength) : '',
        ];
    }

    /** @param resource $socket */
    private function readBytes($socket, int $length): string
    {
        $result = '';
        while (strlen($result) < $length) {
            $chunk = fread($socket, $length - strlen($result));
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('Piper closed the connection during audio synthesis.');
            }
            $result .= $chunk;
        }
        return $result;
    }

    private function wav(string $pcm, int $rate, int $width, int $channels): string
    {
        $blockAlign = $channels * $width;
        $byteRate = $rate * $blockAlign;
        return 'RIFF' . pack('V', 36 + strlen($pcm)) . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, $channels, $rate, $byteRate, $blockAlign, $width * 8)
            . 'data' . pack('V', strlen($pcm)) . $pcm;
    }
}
