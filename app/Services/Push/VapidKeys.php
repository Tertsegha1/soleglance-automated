<?php

namespace App\Services\Push;

use Minishlink\WebPush\VAPID;

/**
 * The server's VAPID key pair. Taken from config when set; otherwise created
 * once and kept in private storage (a persistent volume in Docker), so push
 * works with no setup and survives restarts.
 */
class VapidKeys
{
    public function __construct(private ?string $path = null)
    {
        $this->path ??= storage_path('app/private/vapid.json');
    }

    /** @return array{publicKey: string, privateKey: string} */
    public function get(): array
    {
        $public = config('webpush.public_key');
        $private = config('webpush.private_key');
        if ($public && $private) {
            return ['publicKey' => $public, 'privateKey' => $private];
        }

        return $this->stored() ?? $this->create();
    }

    public function publicKey(): string
    {
        return $this->get()['publicKey'];
    }

    /** Make sure a key pair exists (called on first start, before requests race to create one). */
    public function ensure(): bool
    {
        $existed = (config('webpush.public_key') && config('webpush.private_key')) || $this->stored() !== null;
        $this->get();

        return !$existed;
    }

    private function stored(): ?array
    {
        if (!is_file($this->path)) {
            return null;
        }
        $keys = json_decode((string) file_get_contents($this->path), true);

        return isset($keys['publicKey'], $keys['privateKey']) ? $keys : null;
    }

    private function create(): array
    {
        $keys = VAPID::createVapidKeys();
        @mkdir(dirname($this->path), 0700, true);
        // 'x' fails if another process created the file first; theirs wins.
        $fh = @fopen($this->path, 'x');
        if ($fh === false) {
            usleep(200_000);

            return $this->stored() ?? throw new \RuntimeException("Could not read VAPID keys from {$this->path}");
        }
        fwrite($fh, json_encode(['publicKey' => $keys['publicKey'], 'privateKey' => $keys['privateKey']]));
        fclose($fh);
        @chmod($this->path, 0600);

        return ['publicKey' => $keys['publicKey'], 'privateKey' => $keys['privateKey']];
    }
}
