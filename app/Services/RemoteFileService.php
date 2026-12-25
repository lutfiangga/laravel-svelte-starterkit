<?php

namespace App\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Downloads a file from a link someone pasted, so it can be checked and stored like any other upload.
 *
 * The server makes this request, so a link could try to reach what only the server can see: the hosting's own network,
 * its database or its control panel. Every address, redirects included, therefore has to be a public one.
 */
class RemoteFileService
{
    private const int MAX_BYTES = 5 * 1024 * 1024;

    private const int MAX_REDIRECTS = 3;

    /**
     * @throws ValidationException With one and the same message for every cause, so nobody can use it to scan a network.
     */
    public function fetch(string $url, string $field): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'link');
        app()->terminating(fn (): bool => @unlink($path));

        try {
            $saved = file_put_contents($path, $this->download($url)) > 0;
        } catch (Throwable) {
            $saved = false;
        }

        if (! $saved) {
            throw ValidationException::withMessages([$field => 'Link tidak bisa diambil. Pakai link https langsung ke filenya, maksimal 5 MB, yang bisa dibuka tanpa login.']);
        }

        // Named after its real content: the address says nothing reliable about the type.
        return new UploadedFile($path, 'link.'.((new File($path))->guessExtension() ?? 'bin'), test: true);
    }

    private function download(string $url): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$url, $host, $address] = $this->inspect($url);

            $response = Http::withUserAgent('Mozilla/5.0 (compatible; LinkFetcher/1.0)')->connectTimeout(4)->timeout(10)->withoutRedirecting()->withOptions([
                'proxy' => '',
                // Never unpack: a few compressed kilobytes can grow into gigabytes, and only received bytes are counted.
                'decode_content' => false,
                // Connect to the address that was checked; asking DNS again could give a different answer.
                'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$address}"]],
                'progress' => function (int|float $total, int|float $received): void {
                    if (max($total, $received) > self::MAX_BYTES) {
                        throw new RuntimeException('Too large.');
                    }
                },
            ])->get($url);

            if (! $response->redirect()) {
                $body = $response->throw()->body();

                return strlen($body) <= self::MAX_BYTES ? $body : throw new RuntimeException('Too large.');
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));
        }

        throw new RuntimeException('Too many redirects.');
    }

    /**
     * @return array{string, string, string} The address rebuilt from its checked parts, its host and the host's IP.
     */
    private function inspect(string $url): array
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        if (! extension_loaded('curl')
            || ! filter_var($url, FILTER_VALIDATE_URL)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || array_intersect_key($parts, ['user' => 1, 'pass' => 1]) !== []
            || ($parts['port'] ?? 443) !== 443
            || ! preg_match('/^[a-z0-9.-]+$/', $host)) {
            throw new RuntimeException('Address not allowed.');
        }

        $addresses = $this->resolve($host);

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                throw new RuntimeException('Not a public address.');
            }
        }

        $query = isset($parts['query']) ? "?{$parts['query']}" : '';

        return ["https://{$host}".($parts['path'] ?? '/').$query, $host, $addresses[0] ?? throw new RuntimeException('Unknown host.')];
    }

    /**
     * @return list<string>
     */
    protected function resolve(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }
}
