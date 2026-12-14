<?php

declare(strict_types=1);

namespace CCalcagno\Session;

enum FlashMessageType: string
{
    case Primary = 'primary';
    case Success = 'success';
    case Danger = 'danger';
    case Warning = 'warning';
    case Info = 'info';
}
