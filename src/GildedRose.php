<?php

declare(strict_types=1);

namespace GildedRose;

final class GildedRose
{
    private const AGED_BRIE = 'Aged Brie';

    private const BACKSTAGE_PASSES = 'Backstage passes to a TAFKAL80ETC concert';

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
            if (! $this->isAgedBrie($item) and ! $this->isBackstagePass($item)) {
                if ($item->quality > 0) {
                    if (! $this->isSulfuras($item)) {
                        $this->decreaseQuality($item, 1);
                    }
                }
            } else {
                if ($item->quality < self::MAX_QUALITY) {
                    $this->increaseQuality($item, 1);
                    if ($this->isBackstagePass($item)) {
                        if ($item->sellIn < 11) {
                            if ($item->quality < self::MAX_QUALITY) {
                                $this->increaseQuality($item, 1);
                            }
                        }
                        if ($item->sellIn < 6) {
                            if ($item->quality < self::MAX_QUALITY) {
                                $this->increaseQuality($item, 1);
                            }
                        }
                    }
                }
            }

            if (! $this->isSulfuras($item)) {
                $this->decreaseSellIn($item);
            }

            if ($this->isExpired($item)) {
                if (! $this->isAgedBrie($item)) {
                    if (! $this->isBackstagePass($item)) {
                        if ($item->quality > 0) {
                            if (! $this->isSulfuras($item)) {
                                $this->decreaseQuality($item, 1);
                            }
                        }
                    } else {
                        $item->quality = $item->quality - $item->quality;
                    }
                } else {
                    if ($item->quality < self::MAX_QUALITY) {
                        $this->increaseQuality($item, 1);
                    }
                }
            }
        }
    }

    private function isAgedBrie(Item $item): bool
    {
        return $item->name == self::AGED_BRIE;
    }

    private function isBackstagePass(Item $item): bool
    {
        return $item->name == self::BACKSTAGE_PASSES;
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
