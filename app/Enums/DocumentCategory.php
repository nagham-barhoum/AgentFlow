<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case Policies = 'policies';
    case Procedures = 'procedures';
    case Manuals = 'manuals';
    case Faq = 'faq';
    case General = 'general';
}
