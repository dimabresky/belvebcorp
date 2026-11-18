<?php

namespace Belveb\Media;

use Bitrix\Main\HttpResponse;
use Bitrix\Main\Web\Cookie;

/**
 * The archive as a response: the ZIP goes to the client while it is built, no temporary file.
 * The server locks live until the last byte is sent, the client leaves, or the script dies.
 */
final class ZipResponse extends HttpResponse
{
    public const COOKIE = 'belveb_media_dl';
    private const COOKIE_TTL = 300;

    private bool $completed = false;
    private bool $closed = false;

    /**
     * @param array{albumId: int, count: int, bytes: int, name: string} $plan
     * @param array{files: list<array{name: string, path: string, size: int}>, missing: list<string>, bytes: int} $resolved
     * @param list<string> $locks names from ZipArchiveService::acquire(); released when the response ends
     * @param string $token the client token for the cookie that tells the browser the download began; '' sets no cookie
     */
    public function __construct(
        private readonly array $plan,
        private readonly array $resolved,
        private readonly array $locks,
        private readonly int $userId,
        private readonly string $token,
    ) {
        parent::__construct();
    }

    public function send()
    {
        // A client that leaves stops the script at its next write; the shutdown function then frees the locks.
        register_shutdown_function([$this, 'close']);

        try {
            $this->stream();
            $this->completed = true;
        } finally {
            $this->close();
        }
    }

    /**
     * Frees the locks and logs the download. Safe to call more than once.
     *
     * @internal public for the shutdown function only
     */
    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        $this->closed = true;
        ZipArchiveService::release($this->locks);
        ZipArchiveService::log($this->userId, $this->plan, $this->completed ? 'done' : 'aborted');
    }

    private function stream(): void
    {
        set_time_limit(0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ini_set('zlib.output_compression', '0');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $missing = $this->resolved['missing'] === [] ? '' : ZipArchiveService::missingText($this->resolved['missing']);
        $output = fopen('php://output', 'wb');

        $simulation = null;
        $length = null;
        try {
            $simulation = ZipPacker::create($output, true);
            ZipPacker::fill($simulation, $this->resolved['files'], $missing);
            $length = $simulation->finish();
        } catch (\Throwable) {
            // No exact size: the archive is still sent, only without Content-Length.
            $simulation = null;
        }

        $this->writeHead($length);
        if ($simulation !== null) {
            $simulation->executeSimulation();

            return;
        }
        $zip = ZipPacker::create($output, false);
        ZipPacker::fill($zip, $this->resolved['files'], $missing);
        $zip->finish();
    }

    private function writeHead(?int $length): void
    {
        $name = $this->plan['name'];
        $fallback = str_replace(['"', '\\', '%'], '_', (string) preg_replace('/[^\x20-\x7E]/', '_', $name));
        $this->addHeader('Content-Type', 'application/zip');
        $this->addHeader('Content-Disposition', 'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        $this->addHeader('X-Accel-Buffering', 'no');
        $this->addHeader('Cache-Control', 'no-store');
        $this->addHeader('X-Content-Type-Options', 'nosniff');
        if ($length !== null) {
            $this->addHeader('Content-Length', (string) $length);
        }
        if ($this->token !== '') {
            $cookie = new Cookie(self::COOKIE, $this->token, time() + self::COOKIE_TTL, false);
            $cookie->setHttpOnly(false);
            $this->addCookie($cookie);
        }
        $this->writeHeaders();
    }
}
