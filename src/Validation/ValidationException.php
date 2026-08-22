<?php

namespace Mova\Validation;

class ValidationException extends \Exception
{
    protected Validator $validator;

    public function __construct(Validator $validator)
    {
        parent::__construct('The given data was invalid.');
        $this->validator = $validator;
    }

    public function validator(): Validator
    {
        return $this->validator;
    }

    public function errors(): array
    {
        return $this->validator->errors();
    }
}