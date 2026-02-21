<?php declare(strict_types = 1);

namespace Contributte\Guzzlette\Utils;

use Psr\Http\Message\ResponseInterface;

class Psr7
{

	public static function getBodyContents(ResponseInterface $response): string
	{
		$body = $response->getBody();

		if ($body->isSeekable()) {
			$body->rewind();
		}

		return $body->getContents();
	}

}
