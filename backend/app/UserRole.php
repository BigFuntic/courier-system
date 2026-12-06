<?php

namespace App;

enum UserRole: string
{
    case Dispatcher = 'dispatcher';
    case Courier = 'courier';
}
