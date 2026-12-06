<?php

declare(strict_types=1);

namespace Tests;

use ApprovalTests\Approvals;
use GildedRose\GildedRose;
use GildedRose\Item;
use PHPUnit\Framework\TestCase;

/**
 * Approval tests over the printed inventory.
 *
 * Two complementary baselines are kept on purpose: a single item after one day,
 * where a behaviour change is easy to read, and the thirty-day fixture output,
 * which covers every category and the way they interact. Both of them record
 * behaviour that was read and approved by hand; they are never re-approved
 * without checking the difference first.
 */
final class ApprovalTest extends TestCase
{
    public function testSingleItemAfterOneDay(): void
    {
        $items = [new Item('foo', 0, 0)];
        $gildedRose = new GildedRose($items);
        $gildedRose->updateQuality();

        Approvals::verifyList($items);
    }

    public function testThirtyDays(): void
    {
        ob_start();

        $argv = ['', '30'];
        include __DIR__ . '/../fixtures/texttest_fixture.php';

        $output = ob_get_clean();

        Approvals::verifyString($output);
    }
}
