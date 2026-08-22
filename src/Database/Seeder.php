<?php

namespace Mova\Database;

abstract class Seeder
{
    abstract public function run(): void;
}