<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Tests\Icinga\Module\Graphite\Web\Widget;

use Icinga\Module\Graphite\Graphing\Chart;
use Icinga\Module\Graphite\Graphing\GraphiteWebClient;
use Icinga\Module\Graphite\Graphing\Template;
use Icinga\Module\Graphite\Web\Widget\GraphImage;
use Icinga\Test\BaseTestCase;
use Icinga\Web\Url;
use LogicException;
use RuntimeException;

class GraphImageTest extends BaseTestCase
{
    public function testRenderDoublesTimeRangeOnServerError(): void
    {
        $this->assertSame([60, 120, 240, 480, 960, 1920, 3840], $this->renderUntilFailure(1000000 - 60, 1000000));
    }

    public function testRenderDoesNotRetryEmptyTimeRange(): void
    {
        $this->assertSame([0], $this->renderUntilFailure(1000000, 1000000));
    }

    public function testRenderDoesNotRetryNegativeTimeRange(): void
    {
        $this->assertSame([-60], $this->renderUntilFailure(1000000 + 60, 1000000));
    }

    /**
     * Render a chart while Graphite Web fails every request with an HTTP 500 error
     *
     * @return int[] The time range of each request
     */
    protected function renderUntilFailure(int $from, int $until): array
    {
        $timeRanges = [];
        $client = new class ($timeRanges) extends GraphiteWebClient {
            /** @var int[] */
            protected $timeRanges;

            /**
             * @param int[] $timeRanges
             */
            public function __construct(array &$timeRanges)
            {
                $this->timeRanges = &$timeRanges;
            }

            public function request(Url $url, $method = 'GET', array $headers = [], $body = null)
            {
                $this->timeRanges[] = (int) $url->getParam('until') - (int) $url->getParam('from');

                // GraphImage::render() does not catch this, so endless retrying fails the test.
                if (count($this->timeRanges) > 10) {
                    throw new LogicException('Rendering keeps retrying');
                }

                throw new RuntimeException('Server error: `GET /render` resulted in a `500 Internal Server Error`');
            }
        };

        $chart = (new Chart($client, new Template(), []))
            ->setFrom((string) $from)
            ->setUntil((string) $until);

        try {
            (new GraphImage($chart))->render();
            $this->fail('Rendering succeeded although Graphite Web failed');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('500', $e->getMessage());
        }

        return $timeRanges;
    }
}
