<?php
declare(strict_types=1);

namespace MageOS\ContentSchedule\Test\Unit;

use MageOS\ContentSchedule\Exception\InvalidScheduleException;
use MageOS\ContentSchedule\Observer\NormalizeDates;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

/**
 * Tests the conversion of the posted schedule dates to the column format.
 */
class NormalizeDatesTest extends TestCase
{
    /**
     * UTC ISO 8601 values from the admin form are stored as UTC "Y-m-d H:i:s"; empty values are cleared.
     */
    public function testDatesAreStoredAsUtcAndEmptyOnesCleared(): void
    {
        $page = new DataObject(['publish_at' => '2026-12-01T08:30:00+01:00', 'unpublish_at' => '']);

        (new NormalizeDates())->execute(new Observer(['object' => $page]));

        $this->assertSame('2026-12-01 07:30:00', $page->getData('publish_at'));
        $this->assertNull($page->getData('unpublish_at'));
    }

    /**
     * An invalid date refuses the save instead of silently dropping the schedule.
     */
    public function testInvalidDateIsRefused(): void
    {
        $page = new DataObject(['publish_at' => 'not a date']);

        $this->expectException(InvalidScheduleException::class);

        (new NormalizeDates())->execute(new Observer(['object' => $page]));
    }

    /**
     * An "Unpublish at" earlier than "Publish at" is kept: taken offline on the 1st, back online on the 5th.
     */
    public function testUnpublishBeforePublishIsKept(): void
    {
        $page = new DataObject(['publish_at' => '2026-12-05T08:00:00Z', 'unpublish_at' => '2026-12-01T08:00:00Z']);

        (new NormalizeDates())->execute(new Observer(['object' => $page]));

        $this->assertSame('2026-12-01 08:00:00', $page->getData('unpublish_at'));
        $this->assertSame('2026-12-05 08:00:00', $page->getData('publish_at'));
    }

    /**
     * Equal dates, or only one of them, are accepted.
     */
    public function testEqualOrSingleDatesAreAccepted(): void
    {
        $page = new DataObject(['publish_at' => '2026-12-01T08:00:00Z', 'unpublish_at' => '2026-12-01T08:00:00Z']);
        $block = new DataObject(['publish_at' => null, 'unpublish_at' => '2026-12-01T08:00:00Z']);

        (new NormalizeDates())->execute(new Observer(['object' => $page]));
        (new NormalizeDates())->execute(new Observer(['object' => $block]));

        $this->assertSame('2026-12-01 08:00:00', $page->getData('unpublish_at'));
        $this->assertSame('2026-12-01 08:00:00', $block->getData('unpublish_at'));
    }

    /**
     * A value already in the column format is kept as is, so saving twice does not shift it, whatever PHP's time zone.
     */
    public function testStoredValueIsKept(): void
    {
        $block = new DataObject(['publish_at' => '2026-12-01 07:30:00', 'unpublish_at' => '']);
        $timezone = date_default_timezone_get();
        date_default_timezone_set('America/Los_Angeles');

        try {
            (new NormalizeDates())->execute(new Observer(['object' => $block]));
        } finally {
            date_default_timezone_set($timezone);
        }

        $this->assertSame('2026-12-01 07:30:00', $block->getData('publish_at'));
        $this->assertNull($block->getData('unpublish_at'));
    }
}
