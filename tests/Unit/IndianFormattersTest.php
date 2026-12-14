<?php

use App\Support\IndianPhone;
use App\Support\Money;

test('money helper converts rupees to integer paise and formats INR with Indian grouping', function () {
    expect(Money::toPaise(99))->toBe(9900)
        ->and(Money::toPaise('99.50'))->toBe(9950)
        ->and(Money::toRupees(9900))->toBe(99.0)
        ->and(Money::formatInr(0))->toBe('₹0')
        ->and(Money::formatInr(9900))->toBe('₹99')
        ->and(Money::formatInr(9900, true))->toBe('₹99.00')
        ->and(Money::formatInr(12500000))->toBe('₹1,25,000')
        ->and(Money::formatInr(123456789))->toBe('₹12,34,567.89');
});

test('indian phone helper normalizes, validates, and formats Indian mobile numbers', function () {
    expect(IndianPhone::normalize('9876543210'))->toBe('+919876543210')
        ->and(IndianPhone::normalize('09876543210'))->toBe('+919876543210')
        ->and(IndianPhone::normalize('91-98765-43210'))->toBe('+919876543210')
        ->and(IndianPhone::normalize('+91 98765 43210'))->toBe('+919876543210')
        ->and(IndianPhone::formatDisplay('9876543210'))->toBe('+91 98765 43210')
        ->and(IndianPhone::isValid('9876543210'))->toBeTrue()
        ->and(IndianPhone::isValid('5123456789'))->toBeFalse()
        ->and(IndianPhone::isValid('12345'))->toBeFalse();
});
