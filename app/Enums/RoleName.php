<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'Admin';
    case Marketing = 'Marketing';
    case Finance = 'Finance';
    case Teknis = 'Teknis';
    case Ppic = 'PPIC';
    case Operator = 'Operator';
    case Supervisor = 'Supervisor';
}
