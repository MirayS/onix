<?php

declare(strict_types=1);

namespace MirayS\Onix\Tests\Unit;

use MirayS\Onix\CodeList\CodeList19;
use MirayS\Onix\Product\Contributor;
use MirayS\Onix\Support\PersonNameParts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContributorNameTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invertedNames(): iterable
    {
        yield 'particle in key' => ['Le Guin, Ursula K.', 'Ursula K. Le Guin'];
        yield 'suffix after key' => ['King, Martin Luther, Jr.', 'Martin Luther King Jr.'];
        yield 'particle after names' => ['Beethoven, Ludwig van', 'Ludwig van Beethoven'];
        yield 'roman numeral suffix' => ['Gates, William Henry, III', 'William Henry Gates III'];
        yield 'extra spaces' => ['  Rowling ,  J. K. ', 'J. K. Rowling'];
        yield 'no comma' => ['Madonna', 'Madonna'];
        yield 'two commas, no suffix' => ['Tennyson, Alfred, Lord', 'Tennyson, Alfred, Lord'];
        yield 'empty part' => ['Smith,', 'Smith,'];
        yield 'japanese' => ['山田, 玲子', '山田 玲子'];
        yield 'japanese full-width comma' => ['山田，玲子', '山田 玲子'];
        yield 'korean' => ['김, 영하', '김 영하'];
    }

    #[DataProvider('invertedNames')]
    public function testTurnsPersonNameInvertedIntoNaturalOrder(string $inverted, string $expected): void
    {
        $contributor = (new Contributor())->setPersonNameInverted($inverted);

        self::assertSame($expected, $contributor->getDisplayName());
    }

    public function testComposesNameFromParts(): void
    {
        $contributor = (new Contributor())
            ->setTitlesBeforeNames('Dr')
            ->setNamesBeforeKey('Martin Luther')
            ->setKeyNames('King')
            ->setSuffixToKey('Jr.')
            ->setLettersAfterNames('PhD')
            ->setTitlesAfterNames('Nobel laureate');

        self::assertSame('Dr Martin Luther King Jr.', $contributor->getDisplayName());
    }

    public function testComposesNameWithPrefixToKey(): void
    {
        $contributor = (new Contributor())
            ->setNamesBeforeKey('Ludwig')
            ->setPrefixToKey('van')
            ->setKeyNames('Beethoven');

        self::assertSame('Ludwig van Beethoven', $contributor->getDisplayName());
    }

    public function testPrefersPartsOverPersonNameInverted(): void
    {
        $contributor = (new Contributor())
            ->setPersonNameInverted('Rowling, J. K.')
            ->setNamesBeforeKey('J. K.')
            ->setKeyNames('Rowling');

        self::assertSame('J. K. Rowling', $contributor->getDisplayName());
    }

    public function testPrefersPersonName(): void
    {
        $contributor = (new Contributor())
            ->setPersonName('J. K. Rowling')
            ->setPersonNameInverted('Rowling, Joanne')
            ->setKeyNames('Rowling');

        self::assertSame('J. K. Rowling', $contributor->getDisplayName());
    }

    public function testKeepsJapaneseKeyNameFirstWhenComposing(): void
    {
        $contributor = (new Contributor())
            ->setPersonNameInverted('村上, 春樹')
            ->setNamesBeforeKey('春樹')
            ->setKeyNames('村上');

        self::assertSame('村上 春樹', $contributor->getDisplayName());
    }

    public function testComposesKeyFirstNameWithNamesAfterKey(): void
    {
        $contributor = (new Contributor())
            ->setKeyNames('山田')
            ->setNamesAfterKey('玲子');

        self::assertSame('山田 玲子', $contributor->getDisplayName());
    }

    public function testPersonalNamesComeBeforeCorporateNames(): void
    {
        $contributor = (new Contributor())
            ->addCorporateName('Acme Press')
            ->setPersonNameInverted('Le Guin, Ursula K.');

        self::assertSame('Ursula K. Le Guin', $contributor->getDisplayName());
    }

    public function testFallsBackToCorporateNames(): void
    {
        self::assertSame('Acme Press', (new Contributor())->addCorporateName('Acme Press')->getDisplayName());
        self::assertSame(
            'Acme Press, The',
            (new Contributor())->addCorporateNameInverted('Acme Press, The')->getDisplayName(),
        );
    }

    public function testComposesPartsWithoutKeyNamesAsBefore(): void
    {
        self::assertSame('Ursula', (new Contributor())->setNamesBeforeKey('Ursula')->getDisplayName());
    }

    public function testUnnamedPersonsHaveNoDisplayName(): void
    {
        $contributor = (new Contributor())->setUnnamedPersons(CodeList19::resolve('02'));

        self::assertNull($contributor->getDisplayName());
        self::assertNull($contributor->getNameParts());
    }

    public function testExposesStructuredParts(): void
    {
        $parts = (new Contributor())
            ->setTitlesBeforeNames('Dr')
            ->setNamesBeforeKey('Martin Luther')
            ->setKeyNames('King')
            ->setSuffixToKey('Jr.')
            ->setLettersAfterNames('PhD')
            ->getNameParts();

        self::assertNotNull($parts);
        self::assertSame('King', $parts->keyNames);
        self::assertSame('Martin Luther', $parts->namesBeforeKey);
        self::assertNull($parts->prefixToKey);
        self::assertSame('Jr.', $parts->suffixToKey);
        self::assertSame('Dr', $parts->titlesBeforeNames);
        self::assertSame('PhD', $parts->lettersAfterNames);
        self::assertFalse($parts->isKeyFirst());
    }

    public function testSplitsPartsFromPersonNameInverted(): void
    {
        $parts = (new Contributor())->setPersonNameInverted('King, Martin Luther, Jr.')->getNameParts();

        self::assertEquals(new PersonNameParts('King', 'Martin Luther', suffixToKey: 'Jr.'), $parts);
        self::assertNull((new Contributor())->setPersonNameInverted('Madonna')->getNameParts());
        self::assertNull((new Contributor())->setPersonName('J. K. Rowling')->getNameParts());
    }

    public function testJapanesePartsAreKeyFirst(): void
    {
        $parts = PersonNameParts::fromInverted('山田, 玲子');

        self::assertNotNull($parts);
        self::assertTrue($parts->isKeyFirst());
        self::assertSame('山田', $parts->keyNames);
        self::assertSame('玲子', $parts->namesBeforeKey);
    }
}
