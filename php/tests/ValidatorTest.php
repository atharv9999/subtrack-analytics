<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SubTrack\Validation\Validator;

class ValidatorTest extends TestCase
{
    public function testValidateEmailValid(): void
    {
        $this->assertTrue(Validator::validateEmail('test@example.com'));
        $this->assertTrue(Validator::validateEmail('user.name+tag@domain.co.uk'));
        $this->assertTrue(Validator::validateEmail('simple@test.org'));
    }

    public function testValidateEmailInvalid(): void
    {
        $this->assertFalse(Validator::validateEmail('invalid-email'));
        $this->assertFalse(Validator::validateEmail('test@'));
        $this->assertFalse(Validator::validateEmail('@example.com'));
        $this->assertFalse(Validator::validateEmail('test..double@example.com'));
        $this->assertFalse(Validator::validateEmail('test@invalid'));
    }

    public function testValidatePlanIdValid(): void
    {
        $this->assertTrue(Validator::validatePlanId(1));
        $this->assertTrue(Validator::validatePlanId('2'));
        $this->assertTrue(Validator::validatePlanId(123));
    }

    public function testValidatePlanIdInvalid(): void
    {
        $this->assertFalse(Validator::validatePlanId('abc'));
        $this->assertFalse(Validator::validatePlanId('1.5'));
        $this->assertFalse(Validator::validatePlanId(''));
    }

    public function testValidateActionValid(): void
    {
        $this->assertTrue(Validator::validateAction('cancel'));
        $this->assertTrue(Validator::validateAction('upgrade'));
    }

    public function testValidateActionInvalid(): void
    {
        $this->assertFalse(Validator::validateAction('delete'));
        $this->assertFalse(Validator::validateAction('suspend'));
        $this->assertFalse(Validator::validateAction(''));
        $this->assertFalse(Validator::validateAction('CANCEL')); // case sensitive
    }

    public function testSanitizeString(): void
    {
        $this->assertEquals('hello world', Validator::sanitizeString('  hello world  '));
        $this->assertEquals('test@example.com', Validator::sanitizeString(' test@example.com '));
        $this->assertEquals('', Validator::sanitizeString('   '));
    }
}
