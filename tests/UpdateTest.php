<?php
declare(strict_types=1);

namespace Attlaz;

use Attlaz\Endpoint\AccessTokenEndpoint;
use Attlaz\Endpoint\FlowEndpoint;
use Attlaz\Http\Path;
use Attlaz\MarketPulse\Endpoint\VendorProductEndpoint;
use Attlaz\MarketPulse\Model\StockStatus;
use PHPUnit\Framework\TestCase;

/** What the updates send. Needs no credentials and no network. */
class UpdateTest extends TestCase
{
    public function testFlowRunSendsItsTimeAsRfc3339InUtc(): void
    {
        $endpoint = $this->getMockBuilder(FlowEndpoint::class)->disableOriginalConstructor()->onlyMethods(['requestObject'])->getMock();
        $endpoint->expects($this->once())->method('requestObject')
            ->with(Path::build('/flowruns/:id', ['id' => 'RUN1']), ['status' => 'Complete', 'time' => '2026-05-01T10:30:00.000Z'], 'PATCH')->willReturn([]);

        $endpoint->updateFlowRun('RUN1', 'Complete', new \DateTimeImmutable('2026-05-01T12:30:00+02:00'));
    }

    public function testFlowRunWithoutTimeMeansNow(): void
    {
        $endpoint = $this->getMockBuilder(FlowEndpoint::class)->disableOriginalConstructor()->onlyMethods(['requestObject'])->getMock();
        $endpoint->expects($this->once())->method('requestObject')
            ->with(Path::build('/flowruns/:id', ['id' => 'RUN1']), ['status' => 'Running', 'time' => null], 'PATCH')->willReturn([]);

        $endpoint->updateFlowRun('RUN1', 'Running');
    }

    public function testAccessTokenSendsOnlyItsName(): void
    {
        $endpoint = $this->getMockBuilder(AccessTokenEndpoint::class)->disableOriginalConstructor()->onlyMethods(['requestObject'])->getMock();
        $endpoint->expects($this->once())->method('requestObject')
            ->with(Path::build('/access-tokens/:id', ['id' => 'TOKEN1']), ['name' => 'New'], 'PATCH')->willReturn(null);

        // The mocked API finds no token; what was sent is what counts here
        $this->expectExceptionMessage('no token with id "TOKEN1" found');
        $endpoint->update('TOKEN1', 'New');
    }

    public function testVendorProductSendsOnlyTheGivenFields(): void
    {
        $endpoint = $this->getMockBuilder(VendorProductEndpoint::class)->disableOriginalConstructor()->onlyMethods(['requestObject'])->getMock();
        $endpoint->expects($this->once())->method('requestObject')->with(
            Path::build('/pulse/vendors/:vendorId/products/:id', ['vendorId' => 'VENDOR1', 'id' => 'PRODUCT1']),
            [
                ['op' => 'add', 'path' => 'original_price', 'value' => null],
                ['op' => 'add', 'path' => 'stock_status', 'value' => 'in_stock'],
            ],
            'PATCH',
            true // a product that does not exist is an error, not a success
        )->willReturn([]);

        $endpoint->updateProductFields('VENDOR1', 'PRODUCT1', ['originalPrice' => null, 'stockStatus' => StockStatus::InStock]);
    }

    public function testVendorProductRefusesAFieldThatCannotBeUpdated(): void
    {
        $endpoint = $this->getMockBuilder(VendorProductEndpoint::class)->disableOriginalConstructor()->onlyMethods(['requestObject'])->getMock();
        $endpoint->expects($this->never())->method('requestObject');

        $this->expectException(\InvalidArgumentException::class);
        $endpoint->updateProductFields('VENDOR1', 'PRODUCT1', ['original_price' => 1.0]);
    }
}
