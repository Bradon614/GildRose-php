<?php

declare(strict_types=1);

namespace Tests;

use GildedRose\GildedRose;
use GildedRose\Item;
use PHPUnit\Framework\TestCase;

/**
 * Basic contract of the updater: quantities of items and their names are left
 * untouched, and each item is updated exactly once per call.
 *
 * Per-item business rules are recorded in GildedRoseCharacterizationTest.
 */
final class GildedRoseTest extends TestCase
{
    public function testUpdateQualityKeepsTheItemNameAndTheNumberOfItems(): void
    {
        $items = [new Item('foo', 0, 0)];

        (new GildedRose($items))->updateQuality();

        $this->assertCount(1, $items);
        $this->assertSame('foo', $items[0]->name);
    }

    public function testEachItemIsUpdatedExactlyOncePerDay(): void
    {
        $items = [
            new Item('+5 Dexterity Vest', 10, 20),
            new Item('+5 Dexterity Vest', 10, 20),
        ];

        (new GildedRose($items))->updateQuality();

        // A second update of the same item would leave sellIn at 8 and quality at 18.
        $this->assertSame(9, $items[0]->sellIn);
        $this->assertSame(19, $items[0]->quality);
        $this->assertSame(9, $items[1]->sellIn);
        $this->assertSame(19, $items[1]->quality);
    }
}
