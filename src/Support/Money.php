<?php

namespace SkyHacker\LaravelPayments\Support;

use InvalidArgumentException;
use Stringable;

readonly class Money implements Stringable
{
    /**
     * Currencies with 0 minor units per major unit.
     *
     * @var array<int, string>
     */
    private const ZERO_DECIMAL_CURRENCIES = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA',
        'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    /**
     * Currencies with 3 minor units per major unit.
     *
     * @var array<int, string>
     */
    private const THREE_DECIMAL_CURRENCIES = [
        'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND',
    ];

    public readonly string $currency;

    public function __construct(
        public int $minorAmount,
        string $currency = 'NGN',
    ) {
        $normalizedCurrency = strtoupper(trim($currency));

        if (! preg_match('/^[A-Z]{3}$/', $normalizedCurrency)) {
            throw new InvalidArgumentException(sprintf('Invalid ISO currency code [%s].', $currency));
        }

        if ($minorAmount < 0) {
            throw new InvalidArgumentException('Payment amount cannot be negative.');
        }

        $this->currency = $normalizedCurrency;
    }

    public static function fromMinor(int $minorAmount, string $currency = 'NGN'): self
    {
        return new self($minorAmount, $currency);
    }

    public static function fromMajor(int|float|string $majorAmount, string $currency = 'NGN'): self
    {
        $normalizedCurrency = strtoupper(trim($currency));
        $scale = self::decimalsFor($normalizedCurrency);
        $raw = is_float($majorAmount)
            ? rtrim(rtrim(sprintf('%.10F', $majorAmount), '0'), '.')
            : trim((string) $majorAmount);

        if ($raw === '' || ! preg_match('/^\d+(?:\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException(sprintf('Invalid major amount [%s].', (string) $majorAmount));
        }

        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');

        $excessPrecision = substr($fraction, $scale);

        if ($excessPrecision !== '' && trim($excessPrecision, '0') !== '') {
            throw new InvalidArgumentException(
                sprintf('Amount [%s] has more decimal places than currency [%s] supports.', $raw, $normalizedCurrency),
            );
        }

        $fraction = substr(str_pad($fraction, $scale, '0'), 0, $scale);
        $minorDigits = ltrim($whole . $fraction, '0');
        $minor = $minorDigits === '' ? 0 : filter_var($minorDigits, FILTER_VALIDATE_INT);

        if ($minor === false) {
            throw new InvalidArgumentException(sprintf('Amount [%s] is too large to represent.', $raw));
        }

        return new self($minor, $normalizedCurrency);
    }

    public static function decimalsFor(string $currency): int
    {
        $code = strtoupper(trim($currency));

        if (in_array($code, self::ZERO_DECIMAL_CURRENCIES, true)) {
            return 0;
        }

        if (in_array($code, self::THREE_DECIMAL_CURRENCIES, true)) {
            return 3;
        }

        return 2;
    }

    public function toMajorFloat(): float
    {
        $scale = self::decimalsFor($this->currency);

        if ($scale === 0) {
            return (float) $this->minorAmount;
        }

        return $this->minorAmount / (10 ** $scale);
    }

    public function toMajorString(): string
    {
        $scale = self::decimalsFor($this->currency);

        if ($scale === 0) {
            return (string) $this->minorAmount;
        }

        $divisor = 10 ** $scale;
        $whole = intdiv($this->minorAmount, $divisor);
        $remainder = $this->minorAmount % $divisor;

        return sprintf('%d.%0' . $scale . 'd', $whole, $remainder);
    }

    public function equals(self $other): bool
    {
        return $this->minorAmount === $other->minorAmount
            && $this->currency === $other->currency;
    }

    public function __toString(): string
    {
        return sprintf('%s %s', $this->currency, $this->toMajorString());
    }
}