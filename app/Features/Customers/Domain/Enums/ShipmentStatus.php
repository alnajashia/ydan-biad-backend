<?php

namespace App\Features\Customers\Domain\Enums;

/**
 * Shipment statuses in Ahmed's model (2026-12-13): seven journey
 * states the customer follows step by step, plus two exception
 * states. Labels and descriptions are his words verbatim — the
 * customer app shows them in its status guide.
 */
enum ShipmentStatus: string
{
    case AwaitingPickup = 'awaiting_pickup';
    case ToSourceBranch = 'to_source_branch';
    case AtSourceBranch = 'at_source_branch';
    case InTransit = 'in_transit';
    case AtDestinationBranch = 'at_destination_branch';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case OnHold = 'on_hold';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPickup => 'بانتظار مندوب استلام الشحنة',
            self::ToSourceBranch => 'في طريقها إلى فرع الإرسال',
            self::AtSourceBranch => 'في فرع الإرسال',
            self::InTransit => 'في الطريق إلى فرع الوجهة',
            self::AtDestinationBranch => 'في فرع الوجهة',
            self::OutForDelivery => 'في طريقها إلى المستلم',
            self::Delivered => 'تم التسليم',
            self::Cancelled => 'ملغاة',
            self::OnHold => 'معلقة',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::AwaitingPickup => 'الشحنة ما زالت لدى المرسل، وينتظر وصول المندوب لاستلامها.',
            self::ToSourceBranch => 'استلم المندوب الشحنة من المرسل ويتجه بها إلى الفرع المصدر.',
            self::AtSourceBranch => 'وصلت الشحنة إلى الفرع المصدر.',
            self::InTransit => 'غادرت الشحنة فرع الإرسال باتجاه فرع المحافظة المستقبلة.',
            self::AtDestinationBranch => 'وصلت الشحنة إلى الفرع الذي سيجهزها للتسليم.',
            self::OutForDelivery => 'استلم مندوب التوصيل الشحنة من فرع الوجهة ويتجه بها إلى المستلم.',
            self::Delivered => 'تم تسليم الشحنة إلى المستلم بنجاح.',
            self::Cancelled => 'ألغيت الشحنة قبل إتمامها.',
            self::OnHold => 'توجد مشكلة تتطلب تدخلاً من الإدارة.',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }
}
