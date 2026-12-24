<?php

declare(strict_types=1);

namespace ZipStream\Test;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipStream\Exception\DosTimeOverflowException;
use ZipStream\Time;

class TimeTest extends TestCase
{
    public function testNormalDateToDosTime(): void
    {
        $this->assertSame(
            Time::dateTimeToDosTime(new DateTimeImmutable('2014-11-17T17:46:08Z')),
            1165069764
        );

        // January 1 1980 - DOS Epoch.
        $this->assertSame(
            Time::dateTimeToDosTime(new DateTimeImmutable('1980-01-01T00:00:00+00:00')),
            2162688
        );

        // Local timezone different than UTC.
        $prevLocalTimezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Berlin');
        $this->assertSame(
            Time::dateTimeToDosTime(new DateTimeImmutable('1980-01-01T00:00:00+00:00')),
            2162688
        );
        date_default_timezone_set($prevLocalTimezone);
    }

    #[DataProvider('dosEpochProvider')]
    public function testLocalDosEpochToDosTime(string $dateTime): void
    {
        $this->assertSame(
            2162688,
            Time::dateTimeToDosTime(new DateTimeImmutable($dateTime)),
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dosEpochProvider(): array
    {
        return [
            'UTC' => ['1980-01-01T00:00:00+00:00'],
            'ahead of UTC' => ['1980-01-01T00:00:00+01:00'],
            'behind UTC' => ['1980-01-01T00:00:00-05:00'],
        ];
    }

    #[DataProvider('beforeDosEpochProvider')]
    public function testLocalDateBeforeDosEpoch(string $dateTime): void
    {
        $this->expectException(DosTimeOverflowException::class);

        Time::dateTimeToDosTime(new DateTimeImmutable($dateTime));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function beforeDosEpochProvider(): array
    {
        return [
            'UTC' => ['1979-12-31T23:59:59+00:00'],
            'ahead of UTC' => ['1979-12-31T23:59:59+01:00'],
            // 1980-01-01T00:00:00 in UTC
            'behind UTC' => ['1979-12-31T19:00:00-05:00'],
        ];
    }

    public function testTooEarlyDateToDosTime(): void
    {
        $this->expectException(DosTimeOverflowException::class);

        // January 1 1980 is the minimum DOS Epoch.
        Time::dateTimeToDosTime(new DateTimeImmutable('1970-01-01T00:00:00+00:00'));
    }
}
