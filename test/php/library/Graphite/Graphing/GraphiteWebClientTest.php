<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Tests\Icinga\Module\Graphite\Graphing;

use GuzzleHttp\Psr7\Uri;
use Icinga\Module\Graphite\Graphing\GraphiteWebClient;
use PHPUnit\Framework\TestCase;

class GraphiteWebClientTest extends TestCase
{
    public function testCompleteUriKeepsRepeatedQueryParams(): void
    {
        $client = new GraphiteWebClient(new Uri('http://graphite.example'));

        $this->assertSame(
            'http://graphite.example/render?target=a&target=b',
            (string) $client->completeUri(new Uri('/render?target=a&target=b'))
        );
    }

    public function testCompleteUriAppendsPathToBasePath(): void
    {
        foreach (['http://graphite.example/sub', 'http://graphite.example/sub/'] as $base) {
            $client = new GraphiteWebClient(new Uri($base));

            $this->assertSame(
                'http://graphite.example/sub/render?target=a',
                (string) $client->completeUri(new Uri('/render?target=a')),
                "Base URL: $base"
            );
        }
    }

    public function testCompleteUriKeepsBaseQueryParams(): void
    {
        $client = new GraphiteWebClient(new Uri('http://graphite.example/?k=v'));

        $this->assertSame(
            'http://graphite.example/render?k=v&target=a&target=b',
            (string) $client->completeUri(new Uri('/render?target=a&target=b'))
        );
    }

    public function testCompleteUriWithoutQuery(): void
    {
        $client = new GraphiteWebClient(new Uri('http://graphite.example'));

        $this->assertSame(
            'http://graphite.example/metrics/expand',
            (string) $client->completeUri(new Uri('metrics/expand'))
        );
    }
}
