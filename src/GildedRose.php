<?php

declare(strict_types=1);

namespace GildedRose;

final class GildedRose
{
    private const AGED_BRIE = 'Aged Brie';

    private const BACKSTAGE_PASSES = 'Backstage passes to a TAFKAL80ETC concert';

    private const CONJURED = 'Conjured';

    private const SULFURAS = 'Sulfuras, Hand of Ragnaros';

    private const MAX_QUALITY = 50;

    /**
     * @param Item[] $items
     */
    public function __construct(
        private array $items
    ) {
    }

    public function updateQuality(): void
    {
        foreach ($this->items as $item) {
            $this->updateItem($item);
        }
    }

    private function updateItem(Item $item): void
    {
        if ($this->isSulfuras($item)) {
            // Legendary item: it is never sold and never loses quality.
            return;
        }

        if ($this->isAgedBrie($item)) {
            $this->updateAgedBrie($item);

            return;
        }

        if ($this->isBackstagePass($item)) {
            $this->updateBackstagePass($item);

            return;
        }

        if ($this->isConjured($item)) {
            $this->updateDegradingItem($item, 2);

            return;
        }

        $this->updateNormalItem($item);
    }

    private function updateNormalItem(Item $item): void
    {
        $this->updateDegradingItem($item, 1);
    }

    private function updateDegradingItem(Item $item, int $dailyLoss): void
    {
        $this->decreaseQuality($item, $dailyLoss);

        $this->decreaseSellIn($item);

        if ($this->isExpired($item)) {
            // Expired items degrade twice as fast: the same loss applies twice.
            $this->decreaseQuality($item, $dailyLoss);
        }
    }

    private function updateAgedBrie(Item $item): void
    {
        $this->increaseQuality($item, 1);

        $this->decreaseSellIn($item);

        if ($this->isExpired($item)) {
            $this->increaseQuality($item, 1);
        }
    }

    private function updateBackstagePass(Item $item): void
    {
        // The bonus depends on the sellIn of the day that just ended, so it is
        // computed before the daily decrement.
        $this->increaseQuality($item, $this->backstageIncrement($item->sellIn));

        $this->decreaseSellIn($item);

        if ($this->isExpired($item)) {
            // After the concert the passes are worth nothing.
            $item->quality = 0;
        }
    }

    private function backstageIncrement(int $sellIn): int
    {
        if ($sellIn < 6) {
            return 3;
        }

        if ($sellIn < 11) {
            return 2;
        }

        return 1;
    }

    private function isAgedBrie(Item $item): bool
    {
        return $item->name == self::AGED_BRIE;
    }

    private function isBackstagePass(Item $item): bool
    {
        return $item->name == self::BACKSTAGE_PASSES;
    }

    private function isConjured(Item $item): bool
    {
        return str_starts_with($item->name, self::CONJURED);
    }

    private function isSulfuras(Item $item): bool
    {
        return $item->name == self::SULFURAS;
    }

    private function isExpired(Item $item): bool
    {
        return $item->sellIn < 0;
    }

    private function decreaseSellIn(Item $item): void
    {
        $item->sellIn = $item->sellIn - 1;
    }

    private function decreaseQuality(Item $item, int $amount): void
    {
        if ($item->quality <= 0) {
            return;
        }

        $item->quality = max(0, $item->quality - $amount);
    }

    private function increaseQuality(Item $item, int $amount): void
    {
        if ($item->quality >= self::MAX_QUALITY) {
            return;
        }

        $item->quality = min(self::MAX_QUALITY, $item->quality + $amount);
    }
}
