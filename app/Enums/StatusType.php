<?php

namespace App\Enums;

enum StatusType: string
{
    case Quotation = 'quotation';
    case Order = 'order';
    case Project = 'project';
    case ProjectDt = 'project_dt';
    case ProjectIssue = 'project_issue';
    case Term = 'term';
    case Invoice = 'invoice';
    case Payment = 'payment';
    case Bast = 'bast';
    case Planning = 'planning';
    case ServiceContract = 'service_contract';
    case ServicePeriod = 'service_period';
    case ServiceDaily = 'service_daily';
}
