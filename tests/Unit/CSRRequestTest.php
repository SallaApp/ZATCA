<?php

namespace Salla\ZATCA\Test\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salla\ZATCA\Exception\CSRValidationException;
use Salla\ZATCA\Models\CSRRequest;

class CSRRequestTest extends TestCase
{
    private const VAT_GROUP_UID = '300000000010003';
    private const NON_GROUP_UID = '300000000001003';
    private const MEMBER_TIN = '0123456789';

    #[DataProvider('invalidUids')]
    public function testRejectsInvalidUid(string $uid): void
    {
        $this->expectException(CSRValidationException::class);
        $this->expectExceptionCode(422);

        CSRRequest::make()->setUID($uid);
    }

    public static function invalidUids(): array
    {
        return [
            'letters' => ['3ABCDEFGHIJKLM3'],
            'punctuation' => ['3-0000000000003'],
            'space' => ['3 0000000000003'],
            'short uid' => ['30000000000003'],
            'long uid' => ['3000000000000003'],
            'wrong first digit' => ['400000000000003'],
            'wrong last digit' => ['300000000000004'],
            'trailing newline' => [self::VAT_GROUP_UID . "\n"],
        ];
    }

    #[DataProvider('invalidVatGroupUnits')]
    public function testRejectsInvalidOrganizationalUnitWhenGroupUidIsSet(string $unit): void
    {
        $request = CSRRequest::make()->setUID(self::VAT_GROUP_UID)->setOrganizationalUnitName(self::MEMBER_TIN);

        $this->expectException(CSRValidationException::class);
        $this->expectExceptionCode(422);

        try {
            $request->setOrganizationalUnitName($unit);
        } finally {
            self::assertSame(self::MEMBER_TIN, $request->getOrganizationalUnitName());
        }
    }

    #[DataProvider('invalidVatGroupUnits')]
    public function testRejectsGroupUidWhenInvalidOrganizationalUnitIsSet(string $unit): void
    {
        $request = CSRRequest::make()->setOrganizationalUnitName($unit)->setUID(self::NON_GROUP_UID);

        $this->expectException(CSRValidationException::class);
        $this->expectExceptionCode(422);

        try {
            $request->setUID(self::VAT_GROUP_UID);
        } finally {
            self::assertSame(self::NON_GROUP_UID, $request->getUID());
        }
    }

    public static function invalidVatGroupUnits(): array
    {
        return [
            'branch name' => ['Riyadh Hub'],
            'short tin' => ['012345678'],
            'long tin' => ['01234567890'],
            'empty value' => [''],
            'trailing newline' => [self::MEMBER_TIN . "\n"],
        ];
    }

    public function testAcceptsGroupTinInEitherSetterOrder(): void
    {
        $uidFirst = CSRRequest::make()->setUID(self::VAT_GROUP_UID)->setOrganizationalUnitName(self::MEMBER_TIN);
        $unitFirst = CSRRequest::make()->setOrganizationalUnitName(self::MEMBER_TIN)->setUID(self::VAT_GROUP_UID);

        self::assertSame(self::VAT_GROUP_UID, $uidFirst->getUID());
        self::assertSame(self::MEMBER_TIN, $uidFirst->getOrganizationalUnitName());
        self::assertSame(self::VAT_GROUP_UID, $unitFirst->getUID());
        self::assertSame(self::MEMBER_TIN, $unitFirst->getOrganizationalUnitName());
    }

    public function testAcceptsBranchNameWhenOnlyTheTwelfthDigitIsOne(): void
    {
        $request = CSRRequest::make()->setUID(self::NON_GROUP_UID)->setOrganizationalUnitName('Riyadh Branch');

        self::assertSame('Riyadh Branch', $request->getOrganizationalUnitName());
    }
}
