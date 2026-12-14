<?php

namespace Booni3\DhlExpressRest\Tests;

use Booni3\DhlExpressRest\DHL;
use Booni3\DhlExpressRest\Tests\Support\MockClientFactory;
use Booni3\DhlExpressRest\Tests\Support\ShipmentCreatorFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class RatesNextBusinessDayTest extends TestCase
{
    public function test_next_business_day_is_opt_in(): void
    {
        $history = [];
        $client = MockClientFactory::create([
            new Response(200, ['Content-Type' => 'application/json'], '{"products":[]}'),
            new Response(200, ['Content-Type' => 'application/json'], '{"products":[]}'),
            new Response(200, ['Content-Type' => 'application/json'], '{"products":[]}'),
        ], $history);
        $rates = DHL::make(['user' => 'u', 'pass' => 'p', 'sandbox' => true], $client)->rates();
        $creator = ShipmentCreatorFactory::ratesCreator();

        $rates->retrieve($creator);
        $rates->retrieve($creator, false);
        $rates->retrieve($creator, true);

        $bodies = array_map(static function (array $entry): array {
            return json_decode((string) $entry['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        }, $history);

        $this->assertCount(3, $bodies);
        $this->assertArrayNotHasKey('nextBusinessDay', $bodies[0]);
        $this->assertSame($bodies[0], $bodies[1]);
        $this->assertTrue($bodies[2]['nextBusinessDay']);
        unset($bodies[2]['nextBusinessDay']);
        $this->assertSame($bodies[0], $bodies[2]);
        foreach ($history as $entry) {
            $this->assertSame('POST', $entry['request']->getMethod());
            $this->assertSame('/rates', $entry['request']->getUri()->getPath());
        }
    }
}
