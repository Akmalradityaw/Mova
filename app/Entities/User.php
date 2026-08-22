<?php

namespace App\Entities;

use Mova\Auth\Authenticatable;
use Mova\Database\Model;
use Mova\Support\Traits\AuthenticatesUsers;

class User extends Model implements Authenticatable
{
    use AuthenticatesUsers;

    protected string $table = 'users';
    protected string $primaryKey = 'id';
    protected array $fillable = ['name', 'email', 'password'];
}
