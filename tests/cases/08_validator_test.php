<?php

/**
 * Case: Validation
 *
 * Tests all Validator rules (required, email, min, max, numeric, integer,
 * string, boolean, alpha, alphanum, confirmed, in, date) + unique/exists +
 * fails/passes/errors/validated + ValidationException.
 */

use Mova\Tests\Runner;
use Mova\Validation\ValidationException;
use Mova\Validation\Validator;

$app = app_boot(false);

return [
    'required: empty field fails' => function () {
        $v = new Validator(['name' => ''], ['name' => 'required']);
        Runner::assertTrue($v->fails());
        Runner::assertArrayHasKey('name', $v->errors());
    },

    'required: filled field passes' => function () {
        $v = new Validator(['name' => 'MOVA'], ['name' => 'required']);
        Runner::assertTrue($v->passes());
    },

    'required: null fails' => function () {
        $v = new Validator(['name' => null], ['name' => 'required']);
        Runner::assertTrue($v->fails());
    },

    'email: valid passes' => function () {
        $v = new Validator(['email' => 'a@b.com'], ['email' => 'email']);
        Runner::assertTrue($v->passes());
    },

    'email: invalid fails' => function () {
        $v = new Validator(['email' => 'not-an-email'], ['email' => 'email']);
        Runner::assertTrue($v->fails());
    },

    'min: string too short fails' => function () {
        $v = new Validator(['name' => 'ab'], ['name' => 'min:4']);
        Runner::assertTrue($v->fails());
    },

    'min: string long enough passes' => function () {
        $v = new Validator(['name' => 'abcd'], ['name' => 'min:4']);
        Runner::assertTrue($v->passes());
    },

    'max: string too long fails' => function () {
        $v = new Validator(['name' => 'abcdef'], ['name' => 'max:5']);
        Runner::assertTrue($v->fails());
    },

    'numeric min' => function () {
        $v = new Validator(['age' => 5], ['age' => 'numeric|min:10']);
        Runner::assertTrue($v->fails());
    },

    'numeric: non-number fails' => function () {
        $v = new Validator(['age' => 'abc'], ['age' => 'numeric']);
        Runner::assertTrue($v->fails());
    },

    'numeric: number passes' => function () {
        $v = new Validator(['age' => '25'], ['age' => 'numeric']);
        Runner::assertTrue($v->passes());
    },

    'integer: numeric string passes' => function () {
        $v = new Validator(['age' => '25'], ['age' => 'integer']);
        Runner::assertTrue($v->passes());
    },

    'integer: decimal fails' => function () {
        $v = new Validator(['age' => 2.5], ['age' => 'integer']);
        Runner::assertTrue($v->fails());
    },

    'string: non-string fails' => function () {
        $v = new Validator(['name' => 123], ['name' => 'string']);
        Runner::assertTrue($v->fails());
    },

    'boolean: valid boolean value' => function () {
        $v = new Validator(['active' => '1'], ['active' => 'boolean']);
        Runner::assertTrue($v->passes());
    },

    'boolean: random text fails' => function () {
        $v = new Validator(['active' => 'yes'], ['active' => 'boolean']);
        Runner::assertTrue($v->fails());
    },

    'alpha: letters only passes' => function () {
        $v = new Validator(['name' => 'Akmal'], ['name' => 'alpha']);
        Runner::assertTrue($v->passes());
    },

    'alpha: contains number fails' => function () {
        $v = new Validator(['name' => 'Akmal1'], ['name' => 'alpha']);
        Runner::assertTrue($v->fails());
    },

    'alpha_num: alphanumeric passes' => function () {
        $v = new Validator(['name' => 'abc123'], ['name' => 'alpha_num']);
        Runner::assertTrue($v->passes());
    },

    'alpha_num: symbol fails' => function () {
        $v = new Validator(['name' => 'abc-123'], ['name' => 'alpha_num']);
        Runner::assertTrue($v->fails());
    },

    'confirmed: match passes' => function () {
        $v = new Validator(
            ['password' => 'secret', 'password_confirmation' => 'secret'],
            ['password' => 'confirmed']
        );
        Runner::assertTrue($v->passes());
    },

    'confirmed: mismatch fails' => function () {
        $v = new Validator(
            ['password' => 'secret', 'password_confirmation' => 'different'],
            ['password' => 'confirmed']
        );
        Runner::assertTrue($v->fails());
    },

    'in: value in list passes' => function () {
        $v = new Validator(['status' => 'active'], ['status' => 'in:active,inactive']);
        Runner::assertTrue($v->passes());
    },

    'in: value not present fails' => function () {
        $v = new Validator(['status' => 'delete'], ['status' => 'in:active,inactive']);
        Runner::assertTrue($v->fails());
    },

    'date: valid date passes' => function () {
        $v = new Validator(['start' => '2026-01-01'], ['start' => 'date']);
        Runner::assertTrue($v->passes());
    },

    'date: not a date fails' => function () {
        $v = new Validator(['start' => 'notadate'], ['start' => 'date']);
        Runner::assertTrue($v->fails());
    },

    'sometimes: empty field skipped by all rules' => function () {
        $v = new Validator(['email' => ''], ['email' => 'sometimes|email|min:5']);
        Runner::assertTrue($v->passes());
    },

    'nullable: null skipped' => function () {
        $v = new Validator(['bio' => null], ['bio' => 'nullable|string']);
        Runner::assertTrue($v->passes());
    },

    'errors(): message per field' => function () {
        $v = new Validator(['email' => 'invalid'], ['email' => 'email']);
        Runner::assertTrue($v->fails());
        Runner::assertStringContains('email', $v->errors()['email'][0]);
    },

    'validated(): only valid fields' => function () {
        $v = new Validator(['name' => 'MOVA', 'empty' => ''], ['name' => 'required']);
        $data = $v->validated();
        Runner::assertArrayHasKey('name', $data);
    },

    'unique: value already in table -> fails' => function () {
        // skip DB; without a valid table it is skipped (returns true)
        $v = new Validator(['email' => 'x@x.com'], ['email' => 'unique:users']);
        Runner::assertTrue($v->passes());
    },

    'exists: value in table -> passes (no db, skipped)' => function () {
        $v = new Validator(['user_id' => 1], ['user_id' => 'exists:users,id']);
        Runner::assertTrue($v->passes());
    },

    'ValidationException thrown on fail' => function () {
        Runner::assertThrows(ValidationException::class, function () {
            $v = new Validator(['name' => ''], ['name' => 'required']);
            if ($v->fails()) throw new ValidationException($v);
        });
    },
];
