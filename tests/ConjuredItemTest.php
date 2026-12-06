<?php

declare(strict_types=1);

namespace Tests;

use GildedRose\GildedRose;
use GildedRose\Item;
use PHPUnit\Framework\TestCase;

/**
 * Business rules for Conjured items, as defined by the kata specification.
 *
 * A Conjured item loses two quality points per day, and four per day once its
 * sellIn is negative: the daily loss is doubled, including on the day the item
 * expires. Quality never becomes negative, and an input above 50 is not
 * normalized (the guards only protect the direction of the change).
 *
 * These tests are written before the production code: they are expected to fail
 * until Conjured items stop being handled like normal items.
 */
final class ConjuredItemTest extends TestCase
{
    private const CONJURED_ITEM = 'Conjured Mana Cake';

    private const OTHER_CONJURED_ITEM = 'Conjured Sword';

    /**
     * @dataProvider provideExpectedDailyUpdates
     */
    public function testConjuredItemLosesTwoQualityPointsPerDayAndFourOnceExpired(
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
     * @return iterable<string, array{string, int, int, int, int}>
     */
    public static function provideExpectedDailyUpdates(): iterable
    {
        // Two points per day while the item can still be sold.
        yield 'before expiration' => [self::CONJURED_ITEM, 10, 20, 9, 18];
        yield 'before expiration, close to the deadline' => [self::CONJURED_ITEM, 3, 6, 2, 4];

        // On the expiration day the doubled loss already applies: two points for
        // the day, then two more because sellIn turns negative in that same day.
        yield 'expiration day' => [self::CONJURED_ITEM, 0, 20, -1, 16];
        yield 'expiration day, quality lower than the loss' => [self::CONJURED_ITEM, 0, 3, -1, 0];

        // Once expired, four points per day.
        yield 'already expired' => [self::CONJURED_ITEM, -1, 20, -2, 16];
        yield 'already expired, quality lower than the loss' => [self::CONJURED_ITEM, -1, 3, -2, 0];

        // Quality never becomes negative, but an out-of-range input is not
        // normalized either: the guards protect the direction of the change.
        yield 'quality two cannot go negative' => [self::CONJURED_ITEM, 5, 2, 4, 0];
        yield 'quality one stays at zero' => [self::CONJURED_ITEM, 5, 1, 4, 0];
        yield 'quality zero stays at zero' => [self::CONJURED_ITEM, 5, 0, 4, 0];
        yield 'quality above maximum is not normalized' => [self::CONJURED_ITEM, 5, 60, 4, 58];

        // The rule targets the "Conjured" category, not one exact item name.
        yield 'another conjured item name' => [self::OTHER_CONJURED_ITEM, 5, 6, 4, 4];
    }

    /**
     * The recognition rule is a prefix rule, not a search: only a name that
     * STARTS WITH "Conjured" is a Conjured item. A name that merely contains the
     * word stays an unknown item and keeps the normal degradation rules, exactly
     * like any other unrecognised name.
     */
    public function testNameContainingConjuredButNotStartingWithItIsNotConjured(): void
    {
        $items = [new Item('Mana Cake Conjured', 5, 6)];

        (new GildedRose($items))->updateQuality();

        $this->assertSame(4, $items[0]->sellIn);
        $this->assertSame(5, $items[0]->quality);
    }
}
