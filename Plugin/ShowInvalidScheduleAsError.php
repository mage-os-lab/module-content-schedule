<?php
declare(strict_types=1);

namespace MageOS\ContentSchedule\Plugin;

use Exception;
use MageOS\ContentSchedule\Exception\InvalidScheduleException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Shows the module's validation refusals as an error message without the CRITICAL log entry of addExceptionMessage().
 *
 * The core CMS page save controller reports every refusal with addExceptionMessage(), which logs it as CRITICAL
 * with its trace; a value refused by the module is a user error, not a system one.
 */
class ShowInvalidScheduleAsError
{
    /**
     * Add the message of a module refusal as a plain error; any other exception goes the core way.
     *
     * @param ManagerInterface $subject
     * @param callable $proceed
     * @param Exception $exception
     * @param string|null $alternativeText
     * @param string|null $group
     * @return ManagerInterface
     */
    public function aroundAddExceptionMessage(
        ManagerInterface $subject,
        callable $proceed,
        Exception $exception,
        $alternativeText = null,
        $group = null
    ): ManagerInterface {
        if (!$exception instanceof InvalidScheduleException) {
            return $proceed($exception, $alternativeText, $group);
        }
        return $subject->addErrorMessage($exception->getMessage(), $group);
    }
}
