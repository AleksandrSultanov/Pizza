<?php

namespace App\Services;

use App\Enums\ProductType;
use Illuminate\Support\Collection;

class CartChecker
{
    public const int PIZZA_LIMIT = 10;
    public const int DRINK_LIMIT = 20;

    public function message(Collection $products, array $lines): ?string
    {
        return $this->stockMessage($products, $lines) ?? $this->limitMessage($products, $lines);
    }

    private function stockMessage(Collection $products, array $lines): ?string
    {
        $titles = [];

        foreach ($lines as $id => $quantity) {
            $product = $products->get($id);
            $quantity = (int) $quantity;

            if ($product === null || $quantity > $product->quantity) {
                $titles[] = $product?->title ?? 'товар';
            }
        }

        if ($titles === []) {
            return null;
        }

        $label = count($titles) === 1 ? 'товара' : 'товаров';

        return 'Недостаточно '.$label.' «'.implode('», «', $titles).'» на складе';
    }

    private function limitMessage(Collection $products, array $lines): ?string
    {
        $pizzas = 0;
        $drinks = 0;

        foreach ($lines as $id => $quantity) {
            $type = $products->get($id)?->type;
            $quantity = (int) $quantity;

            if ($type === ProductType::Pizza->value) {
                $pizzas += $quantity;
            } elseif ($type === ProductType::Drink->value) {
                $drinks += $quantity;
            }
        }

        $exceeded = array_filter([
            $pizzas > self::PIZZA_LIMIT ? 'пиццам' : null,
            $drinks > self::DRINK_LIMIT ? 'напиткам' : null,
        ]);

        if ($exceeded === []) {
            return null;
        }

        return 'Превышен лимит по '.implode(' и ', $exceeded);
    }
}
