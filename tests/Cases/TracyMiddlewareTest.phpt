<?php declare(strict_types = 1);

namespace Tests\Cases;

use Contributte\Guzzlette\Middleware\TracyMiddleware;
use Contributte\Guzzlette\SnapshotStack;
use Contributte\Tester\Toolkit;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tester\Assert;

require_once __DIR__ . '/../bootstrap.php';

Toolkit::test(function (): void {
	$snapshotStack = new SnapshotStack();
	$tracyMiddleware = new TracyMiddleware($snapshotStack);

	$mock = new MockHandler([
		new Response(200, ['Content-Type' => 'application/json'], '{"status":"ok"}'),
		new RequestException('Error Communicating with Server', new Request('GET', 'https://example.com/fail')),
	]);

	$handler = HandlerStack::create($mock);
	$handler->push($tracyMiddleware->create(), 'tracy');

	$client = new Client([
		'handler' => $handler,
	]);

	Assert::same(200, $client->request('GET', '/ok')->getStatusCode());
	Assert::exception(
		static fn () => $client->request('GET', '/fail'),
		RequestException::class,
	);

	$history = $tracyMiddleware->getHistory();

	Assert::same(2, $tracyMiddleware->getRequests());
	Assert::same(2, count($history));
	Assert::same(null, $history[0]['error']);
	Assert::same(null, $history[1]['response']);
	Assert::same(1, count($snapshotStack->getSnapshots()));
	Assert::true($tracyMiddleware->getTime() >= 0.0);
});
