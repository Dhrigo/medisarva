<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Tests\TestCase;

class PoliValidationLogicTest extends TestCase
{
    public function test_poli_validation_logic_enforces_alphanum_and_min_length()
    {
        // Mock the verifier so 'unique' doesn't hit the DB
        $verifier = $this->createMock(PresenceVerifierInterface::class);
        $verifier->method('getCount')->willReturn(0); // Pretend no duplicates exist

        // The exact rules we put in the controller
        $rules = [
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|alpha_num|min:3|max:50|unique:polis,kode',
            'jenis' => 'required|string|max:100',
        ];

        // 1. FAIL: '-' (Special char)
        $v1 = Validator::make([
            'nama' => 'Test',
            'kode' => '-',
            'jenis' => 'Umum',
        ], $rules);
        $v1->setPresenceVerifier($verifier);
        $this->assertTrue($v1->fails(), "Validator should fail for input '-'");
        $this->assertTrue($v1->errors()->has('kode'), "Errors should include 'kode' for input '-'");

        // 2. FAIL: 'AB' (Too short)
        $v2 = Validator::make([
            'nama' => 'Test',
            'kode' => 'AB',
            'jenis' => 'Umum',
        ], $rules);
        $v2->setPresenceVerifier($verifier);
        $this->assertTrue($v2->fails(), "Validator should fail for input 'AB'");
        $this->assertTrue($v2->errors()->has('kode'), "Errors should include 'kode' for input 'AB'");

        // 3. PASS: 'ABC' (Alpha, 3 chars)
        $v3 = Validator::make([
            'nama' => 'Test',
            'kode' => 'ABC',
            'jenis' => 'Umum',
        ], $rules);
        $v3->setPresenceVerifier($verifier);
        $this->assertFalse($v3->fails(), "Validator should pass for input 'ABC'");

        // 4. PASS: 'A01' (Alphanumeric, 3 chars)
        $v4 = Validator::make([
            'nama' => 'Test',
            'kode' => 'A01',
            'jenis' => 'Umum',
        ], $rules);
        $v4->setPresenceVerifier($verifier);
        $this->assertFalse($v4->fails(), "Validator should pass for input 'A01'");
    }
}
