<?php

namespace App\Data;

use RuntimeException;

class DemoStore
{
    private string $dataPath;

    private string $lockPath;

    public function __construct()
    {
        $this->dataPath = storage_path('app/demo_data.json');
        $this->lockPath = storage_path('app/demo_data.lock');
    }

    public function read(): array
    {
        if (! file_exists($this->dataPath)) {
            return $this->transaction(fn (array $data) => $data);
        }

        $raw = file_get_contents($this->dataPath);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return $this->reset();
        }

        return $decoded;
    }

    public function transaction(callable $callback): mixed
    {
        $directory = dirname($this->dataPath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($this->lockPath, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka kunci penyimpanan lokal.');
        }

        try {
            flock($handle, LOCK_EX);

            if (! file_exists($this->dataPath)) {
                $data = DemoSeedData::build();
                $this->writeRaw($data);
            } else {
                $raw = file_get_contents($this->dataPath);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                $data = is_array($decoded) ? $decoded : DemoSeedData::build();
            }

            $result = $callback($data);
            $this->writeRaw($data);

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function reset(): array
    {
        return $this->transaction(function (array &$data): array {
            $data = DemoSeedData::build();

            return $data;
        });
    }

    public function nextId(array $rows): int
    {
        if ($rows === []) {
            return 1;
        }

        return max(array_map(fn (array $row): int => (int) ($row['id'] ?? 0), $rows)) + 1;
    }

    private function writeRaw(array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Gagal menyusun data penyimpanan.');
        }

        $tmpPath = $this->dataPath.'.tmp';
        file_put_contents($tmpPath, $json, LOCK_EX);
        rename($tmpPath, $this->dataPath);
    }
}
