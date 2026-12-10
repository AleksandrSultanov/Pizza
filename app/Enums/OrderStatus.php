<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Working = 'В работе';
    case Delivering = 'Доставляется';
}
