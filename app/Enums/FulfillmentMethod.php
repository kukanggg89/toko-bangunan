<?php

namespace App\Enums;

enum FulfillmentMethod: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Delivery',
            self::Pickup => 'Pick Up',
        };
    }
}
