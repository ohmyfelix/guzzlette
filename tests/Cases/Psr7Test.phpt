<?php declare(strict_types = 1);

namespace Tests\Cases;

use Contributte\Guzzlette\Utils\Psr7;
use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Tester\Assert;

require_once __DIR__ . '/../bootstrap.php';

Toolkit::test(function (): void {
	$response = new Response(200, [], 'Hello World');
	$response->getBody()->read(5);

	Assert::same('Hello World', Psr7::getBodyContents($response));
	Assert::same('Hello World', Psr7::getBodyContents($response));
});
