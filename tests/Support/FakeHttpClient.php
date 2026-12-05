<?php

declare(strict_types=1);

namespace PaySafe\Tests\Support;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class FakeHttpClient implements ClientInterface
{
    /** @var list<ResponseInterface|\Throwable|\Closure(RequestInterface): ResponseInterface> */
    private array $queue = [];
    /** @var list<RequestInterface> */
    public array $requests = [];

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        if ($this->queue === []) {
            throw new \LogicException('No queued response for ' . $request->getMethod() . ' ' . $request->getUri());
        }
        $next = array_shift($this->queue);
        if ($next instanceof \Throwable) {
            throw $next;
        }
        if ($next instanceof \Closure) {
            return $next($request);
        }

        return $next;
    }

    public function queue(ResponseInterface|\Throwable|\Closure $item): self
    {
        $this->queue[] = $item;

        return $this;
    }

    /**
     * @param array<string, mixed>|string|null $body
     * @param array<string, string> $headers
     */
    public function json(int $status, array|string|null $body, array $headers = []): self
    {
        $raw = \is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : ($body ?? '');
        $headers += ['Content-Type' => 'application/json', 'X-Request-ID' => 'req_01J7A9Q0K3M4N5P6R7S8T9V0W1'];

        return $this->queue(new Response($status, $headers, $raw));
    }

    public function last(): RequestInterface
    {
        $last = end($this->requests);
        if ($last === false) {
            throw new \LogicException('No request was sent');
        }

        return $last;
    }

    /**
     * @return array<string, mixed>
     */
    public function lastBody(): array
    {
        $decoded = json_decode((string) $this->last()->getBody(), true);

        return \is_array($decoded) ? $decoded : [];
    }

    public function pending(): int
    {
        return \count($this->queue);
    }
}
