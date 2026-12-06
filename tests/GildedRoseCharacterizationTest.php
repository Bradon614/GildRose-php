<?php

declare(strict_types=1);

namespace Tests;

use GildedRose\GildedRose;
use GildedRose\Item;
use PHPUnit\Framework\TestCase;

/**
 * Characterization tests: they record what the code does TODAY, not what the
 * Gilded Rose specification asks for.
 *
 * Why they exist: the next steps refactor updateQuality() without changing its
 * observable behavior. These tests are the safety net that proves it.
 *
 * When current behavior differs from the kata specification, the test name and
 * the comment above it say so explicitly. Such tests must be rewritten (not
 * barely "re-approved") when the discrepancy is fixed in a dedicated step.
 */
final class GildedRoseCharacterizationTest extends TestCase
{
    private const AGED_BRIE = 'Aged Brie';

    private const BACKSTAGE_PASSES = 'Backstage passes to a TAFKAL80ETC concert';

    private const SULFURAS = 'Sulfuras, Hand of Ragnaros';

    private const NORMAL_ITEM = '+5 Dexterity Vest';

    /**
     * @dataProvider provideOneDayUpdates
     */
    public function testOneDayLeavesTheItemInTheRecordedState(
        string $name,
        int $sellInBefore,
        int $qualityBefore,
        int $sellInAfter,
        int $qualityAfter
    ): void {
        $items = [new Item($name, $sellInBefore, $qualityBefore)];

        (new GildedRose($items))->updateQuality();

        $this->assertSame($sellInAfter, $items[0]->sellIn, 'sellIn after one day');
        $this->assertSame($qualityAfter, $items[0]->quality, 'quality after one day');
    }

    /**
     * Each data set is one item, before and after a single updateQuality() call.
     *
     * @return iterable<string, array{string, int, int, int, int}>
     */
    public static function provideOneDayUpdates(): iterable
    {
        // Normal items lose one quality point per day, and two once expired.
        yield 'normal item, ten days left' => [self::NORMAL_ITEM, 10, 20, 9, 19];
        yield 'normal item, last day before expiration' => [self::NORMAL_ITEM, 1, 20, 0, 19];
        yield 'normal item, expiration day' => [self::NORMAL_ITEM, 0, 20, -1, 18];
        yield 'normal item, already expired' => [self::NORMAL_ITEM, -1, 20, -2, 18];

        // Quality boundaries of normal items: zero is a floor, but a value
        // above 50 given at construction is NOT brought back to 50.
        yield 'normal item at minimum quality' => [self::NORMAL_ITEM, 5, 0, 4, 0];
        yield 'normal item at quality one' => [self::NORMAL_ITEM, 5, 1, 4, 0];
        yield 'normal expired item cannot go below zero' => [self::NORMAL_ITEM, -1, 0, -2, 0];
        yield 'normal item built above maximum quality is not normalized' => [self::NORMAL_ITEM, 5, 60, 4, 59];
        // A negative quality given at construction is not corrected either: the
        // guard is 'quality > 0', not a clamp to zero.
        yield 'normal item built below minimum quality is not corrected' => [self::NORMAL_ITEM, -1, -5, -2, -5];

        // Aged Brie gains quality, and gains twice as fast once expired.
        yield 'aged brie, ten days left' => [self::AGED_BRIE, 2, 0, 1, 1];
        yield 'aged brie reaching the maximum quality' => [self::AGED_BRIE, 5, 49, 4, 50];
        yield 'aged brie at maximum quality' => [self::AGED_BRIE, 5, 50, 4, 50];
        yield 'aged brie on its expiration day' => [self::AGED_BRIE, 0, 48, -1, 50];
        yield 'aged brie already expired' => [self::AGED_BRIE, -1, 49, -2, 50];
        // Above 50, Aged Brie receives no increment at all (guard 'quality < 50').
        yield 'aged brie built above maximum quality is not normalized' => [self::AGED_BRIE, -1, 60, -2, 60];

        // Backstage passes: the thresholds 10 and 5 are checked on sellIn
        // BEFORE the daily decrement, hence the 11 / 6 boundary cases below.
        yield 'backstage passes, far from the concert' => [self::BACKSTAGE_PASSES, 15, 20, 14, 21];
        yield 'backstage passes, eleven days left' => [self::BACKSTAGE_PASSES, 11, 10, 10, 11];
        yield 'backstage passes, ten days left' => [self::BACKSTAGE_PASSES, 10, 10, 9, 12];
        yield 'backstage passes, six days left' => [self::BACKSTAGE_PASSES, 6, 10, 5, 12];
        yield 'backstage passes, five days left' => [self::BACKSTAGE_PASSES, 5, 10, 4, 13];
        yield 'backstage passes, one day left' => [self::BACKSTAGE_PASSES, 1, 10, 0, 13];
        yield 'backstage passes capped at 50, ten days left' => [self::BACKSTAGE_PASSES, 10, 49, 9, 50];
        yield 'backstage passes capped at 50, five days left' => [self::BACKSTAGE_PASSES, 5, 49, 4, 50];
        yield 'backstage passes on the concert day' => [self::BACKSTAGE_PASSES, 0, 20, -1, 0];
        yield 'backstage passes after the concert' => [self::BACKSTAGE_PASSES, -1, 20, -2, 0];
        // Out-of-range qualities are kept as given: the implementation guards
        // ('quality < 50', 'quality > 0') instead of clamping the value.
        yield 'backstage passes built above maximum quality get no bonus' => [self::BACKSTAGE_PASSES, 5, 60, 4, 60];
        yield 'backstage passes above maximum quality are still reset after the concert' => [self::BACKSTAGE_PASSES, -1, 60, -2, 0];
        yield 'backstage passes built below minimum quality are not floored' => [self::BACKSTAGE_PASSES, 5, -5, 4, -2];

        // Sulfuras (legendary): neither sellIn nor quality moves. A Sulfuras
        // built with another quality is kept as is: there is no normalization.
        yield 'sulfuras, ten days left' => [self::SULFURAS, 5, 80, 5, 80];
        yield 'sulfuras on the expiration day' => [self::SULFURAS, 0, 80, 0, 80];
        yield 'sulfuras already expired' => [self::SULFURAS, -1, 80, -1, 80];
        yield 'sulfuras built with another quality is not normalized' => [self::SULFURAS, 5, 40, 5, 40];
        yield 'sulfuras built with negative quality is not normalized' => [self::SULFURAS, 5, -10, 5, -10];
    }

    /**
     * KNOWN DISCREPANCY, to be fixed in the dedicated "Conjured" step.
     *
     * The kata says Conjured items lose quality twice as fast as normal items.
     * Today they lose exactly one point per day, before and after expiration,
     * because updateQuality() only recognizes Aged Brie, Backstage passes and
     * Sulfuras by name.
     *
     * This test records the CURRENT behavior on purpose: it is the "before"
     * picture the future fix will have to change.
     */
    public function testConjuredItemsCurrentlyDegradeLikeNormalItems(): void
    {
        $items = [
            new Item('Conjured Mana Cake', 3, 6),
            new Item('Conjured Mana Cake', 0, 6),
            new Item('Conjured Mana Cake', -1, 6),
        ];

        (new GildedRose($items))->updateQuality();

        $this->assertSame(2, $items[0]->sellIn);
        $this->assertSame(5, $items[0]->quality, 'kata expects 4: Conjured loses two points per day');

        $this->assertSame(-1, $items[1]->sellIn);
        $this->assertSame(4, $items[1]->quality, 'kata expects 2: Conjured loses four points on the expiration day');

        $this->assertSame(-2, $items[2]->sellIn);
        $this->assertSame(4, $items[2]->quality, 'kata expects 2: Conjured loses two points once expired');
    }

    /**
     * The current implementation has no explicit list of known items: every name
     * that is not Aged Brie, Backstage passes or Sulfuras is handled as a normal
     * item. A typo in a name therefore changes behavior silently.
     *
     * Recorded as-is; no exception and no normalization are added in this step.
     */
    public function testUnknownItemNamesAreCurrentlyHandledLikeNormalItems(): void
    {
        $items = [new Item('Mystery Item', 0, 10)];

        (new GildedRose($items))->updateQuality();

        $this->assertSame(-1, $items[0]->sellIn);
        $this->assertSame(8, $items[0]->quality);
    }
}
