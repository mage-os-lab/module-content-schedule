<?php
declare(strict_types=1);

namespace MageOS\ContentSchedule\Test\Unit;

use Exception;
use MageOS\ContentSchedule\Exception\InvalidScheduleException;
use MageOS\ContentSchedule\Plugin\ShowInvalidScheduleAsError;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the module's validation refusals reach the admin user without a CRITICAL log entry.
 */
class ShowInvalidScheduleAsErrorTest extends TestCase
{
    /**
     * A refusal of the module is added as a plain error message; the core method, which logs it, is not called.
     */
    public function testRefusalIsAnErrorMessageNotLogged(): void
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage')
            ->with('"Redirect when disabled" cannot be the page itself.')->willReturnSelf();

        $result = (new ShowInvalidScheduleAsError())->aroundAddExceptionMessage(
            $messages,
            fn () => $this->fail('addExceptionMessage() logs as CRITICAL'),
            new InvalidScheduleException(__('"Redirect when disabled" cannot be the page itself.'))
        );

        $this->assertSame($messages, $result);
    }

    /**
     * Any other exception goes through the core method.
     */
    public function testOtherExceptionGoesTheCoreWay(): void
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->never())->method('addErrorMessage');
        $called = false;

        (new ShowInvalidScheduleAsError())->aroundAddExceptionMessage(
            $messages,
            function () use (&$called, $messages): ManagerInterface {
                $called = true;
                return $messages;
            },
            new Exception('Database down')
        );

        $this->assertTrue($called);
    }
}
