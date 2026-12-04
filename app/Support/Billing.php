<?php

namespace App\Support;

use App\Enums\ServiceStatus;
use App\Models\Customer;

class Billing
{
    /** Order milik pelanggan yang biaya finalnya sudah ada tetapi belum lunas (diterima < biaya final). */
    public static function unpaidOrders(Customer $customer)
    {
        return $customer->serviceOrders()
            ->whereNotNull('final_cost')
            ->whereNotIn('current_status', [ServiceStatus::Rejected->value, ServiceStatus::Cancelled->value])
            ->whereRaw("final_cost > (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.service_order_id = service_orders.id AND p.payment_status = 'paid')");
    }
}
