<?php

declare(strict_types=1);

namespace MirayS\Onix\Support;

/**
 * The structured parts of a person's name (ONIX P.7.6 to P.7.13).
 *
 * Built either from the structured name elements of a Contributor or by splitting a
 * PersonNameInverted value. A split value cannot tell a particle from a given name, so
 * "Beethoven, Ludwig van" gives namesBeforeKey "Ludwig van" and no prefixToKey.
 */
final class PersonNameParts
{
    /**
     * Generational suffixes recognised after a second comma of an inverted name.
     */
    private const SUFFIXES = [
        'jr', 'jr.', 'jnr', 'jnr.', 'junior',
        'sr', 'sr.', 'snr', 'snr.', 'senior',
        'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x',
    ];

    private const CJK = '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u';

    public function __construct(
        public readonly string $keyNames,
        public readonly ?string $namesBeforeKey = null,
        public readonly ?string $prefixToKey = null,
        public readonly ?string $namesAfterKey = null,
        public readonly ?string $suffixToKey = null,
        public readonly ?string $titlesBeforeNames = null,
        public readonly ?string $lettersAfterNames = null,
        public readonly ?string $titlesAfterNames = null,
    ) {
    }

    /**
     * Splits an inverted name ("Key, Before" or "Key, Before, Suffix").
     *
     * Returns null when the value does not split unambiguously: no comma, an empty part,
     * or more than one comma unless the last part is a generational suffix such as "Jr.".
     * Names in Han, Kana or Hangul script also accept the full-width comma.
     */
    public static function fromInverted(string $name): ?self
    {
        $separator = preg_match(self::CJK, $name) === 1 ? '/[,，]/u' : '/,/';
        $parts = array_map('trim', preg_split($separator, $name) ?: []);

        if (in_array('', $parts, true)) {
            return null;
        }

        if (count($parts) === 2) {
            return new self($parts[0], $parts[1]);
        }

        if (count($parts) === 3 && in_array(mb_strtolower($parts[2]), self::SUFFIXES, true)) {
            return new self($parts[0], $parts[1], suffixToKey: $parts[2]);
        }

        return null;
    }

    /**
     * Whether the name is written key name first, as names in Han, Kana or Hangul are.
     */
    public function isKeyFirst(): bool
    {
        return preg_match(self::CJK, $this->keyNames) === 1;
    }

    /**
     * The name in natural reading order, without letters or titles after the names.
     *
     * "Ursula K. Le Guin", "Martin Luther King Jr."; for Han, Kana and Hangul names the key
     * name stays first: "山田 玲子".
     */
    public function getDisplayName(): string
    {
        $parts = $this->isKeyFirst()
            ? [
                $this->titlesBeforeNames,
                $this->prefixToKey,
                $this->keyNames,
                $this->suffixToKey,
                $this->namesBeforeKey,
                $this->namesAfterKey,
            ]
            : [
                $this->titlesBeforeNames,
                $this->namesBeforeKey,
                $this->prefixToKey,
                $this->keyNames,
                $this->namesAfterKey,
                $this->suffixToKey,
            ];

        return implode(' ', array_filter($parts, static fn (?string $part): bool => $part !== null && $part !== ''));
    }
}
