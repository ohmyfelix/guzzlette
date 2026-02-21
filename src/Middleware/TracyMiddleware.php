<?php declare(strict_types = 1);

namespace Contributte\Guzzlette\Middleware;

use Contributte\Guzzlette\Snapshot;
use Contributte\Guzzlette\SnapshotStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\TransferStats;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class TracyMiddleware
{

	/** @var array<array{request: RequestInterface, response: ResponseInterface|null, error: mixed, options: array<string, mixed>, stats: TransferStats|null}> */
	private array $history = [];

	private SnapshotStack $snapshotStack;

	public function __construct(SnapshotStack $snapshotStack)
	{
		$this->snapshotStack = $snapshotStack;
	}

	/**
	 * @return array<array{request: RequestInterface, response: ResponseInterface|null, error: mixed, options: array<string, mixed>, stats: TransferStats|null}>
	 */
	public function getHistory(): array
	{
		return $this->history;
	}

	public function getRequests(): int
	{
		return count($this->history);
	}

	public function getTime(): float
	{
		$time = 0.0;

		foreach ($this->history as $history) {
			if ($history['stats'] !== null) {
				$time += $history['stats']->getTransferTime();
			}
		}

		return $time * 1000;
	}

	public function create(): callable
	{
		return fn (callable $handler): callable => function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
			$startTime = microtime(true);

			$state = new class
			{

				public ?TransferStats $stats = null;

			};

			$onStats = $options['on_stats'] ?? null;
			$options['on_stats'] = static function (TransferStats $stats) use ($state, $onStats): void {
				$state->stats = $stats;

				if (is_callable($onStats)) {
					$onStats($stats);
				}
			};

			return $handler($request, $options)->then(
				function (ResponseInterface $response) use ($request, $options, $startTime, $state): ResponseInterface {
					$this->history[] = [
						'request' => $request,
						'response' => $response,
						'error' => null,
						'options' => $options,
						'stats' => $state->stats,
					];

					$this->snapshotStack->addSnapshot(new Snapshot(
						$request,
						$response,
						$state->stats?->getTransferTime() ?? (microtime(true) - $startTime),
					));

					return $response;
				},
				function (mixed $reason) use ($request, $options, $state) {
					$this->history[] = [
						'request' => $request,
						'response' => null,
						'error' => $reason,
						'options' => $options,
						'stats' => $state->stats,
					];

					return Create::rejectionFor($reason);
				},
			);
		};
	}

}
