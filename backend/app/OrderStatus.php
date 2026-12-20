<?php

namespace App;

enum OrderStatus: string
{
    case NewOrder = 'new';
    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::NewOrder => 'Новый',
            self::Assigned => 'Назначен',
            self::Accepted => 'Принят',
            self::InTransit => 'В пути',
            self::Delivered => 'Доставлен',
            self::Rejected => 'Отклонён',
            self::Cancelled => 'Отменён',
        };
    }

    public function nextForCourier(): ?self
    {
        return match ($this) {
            self::Assigned => self::Accepted,
            self::Accepted => self::InTransit,
            self::InTransit => self::Delivered,
            default => null,
        };
    }
}
