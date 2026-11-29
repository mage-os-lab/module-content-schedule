<?php
declare(strict_types=1);

namespace MageOS\ContentSchedule\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A value entered by the admin user that the module refuses: shown to the user, not logged as a system error.
 */
class InvalidScheduleException extends LocalizedException
{
}
