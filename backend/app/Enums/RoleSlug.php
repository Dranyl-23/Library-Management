<?php

namespace App\Enums;

enum RoleSlug: string
{
    case Admin = 'admin';
    case Librarian = 'librarian';
    case Member = 'member';
}
