<?php

declare(strict_types=1);

namespace MirayS\Onix\Support;

trait ContributorShortcuts
{
    /**
     * The contributor's name for display, a person's name in natural order ("Ursula K. Le Guin").
     *
     * Tries PersonName, then the structured name parts when KeyNames is present, then
     * PersonNameInverted turned into natural order when it splits unambiguously (as is
     * otherwise), then CorporateName and CorporateNameInverted. Names in Han, Kana or Hangul
     * keep the key name first. Letters and titles after the names are left out.
     */
    public function getDisplayName(): ?string
    {
        $name = $this->firstValue($this->getPersonName());

        if ($name !== null) {
            return $name;
        }

        if ($this->firstValue($this->getKeyNames()) !== null) {
            return $this->getNameParts()?->getDisplayName();
        }

        $inverted = $this->firstValue($this->getPersonNameInverted());

        if ($inverted !== null) {
            return PersonNameParts::fromInverted($inverted)?->getDisplayName() ?? $inverted;
        }

        $name = $this->firstValue($this->getCorporateName())
            ?? $this->firstValue($this->getCorporateNameInverted());

        if ($name !== null) {
            return $name;
        }

        $parts = array_filter([
            $this->firstValue($this->getTitlesBeforeNames()),
            $this->firstValue($this->getNamesBeforeKey()),
            $this->firstValue($this->getPrefixToKey()),
            $this->firstValue($this->getNamesAfterKey()),
            $this->firstValue($this->getSuffixToKey()),
        ]);

        return $parts === [] ? null : implode(' ', $parts);
    }

    /**
     * The structured parts of a person's name.
     *
     * Taken from the name part elements when KeyNames is present, otherwise split from
     * PersonNameInverted when that is unambiguous; null when neither is available.
     */
    public function getNameParts(): ?PersonNameParts
    {
        $keyNames = $this->firstValue($this->getKeyNames());

        if ($keyNames !== null) {
            return new PersonNameParts(
                $keyNames,
                namesBeforeKey: $this->firstValue($this->getNamesBeforeKey()),
                prefixToKey: $this->firstValue($this->getPrefixToKey()),
                namesAfterKey: $this->firstValue($this->getNamesAfterKey()),
                suffixToKey: $this->firstValue($this->getSuffixToKey()),
                titlesBeforeNames: $this->firstValue($this->getTitlesBeforeNames()),
                lettersAfterNames: $this->firstValue($this->getLettersAfterNames()),
                titlesAfterNames: $this->firstValue($this->getTitlesAfterNames()),
            );
        }

        $inverted = $this->firstValue($this->getPersonNameInverted());

        return $inverted === null ? null : PersonNameParts::fromInverted($inverted);
    }

    public function isAuthor(): bool
    {
        return $this->hasRole('A01');
    }

    public function hasRole(string ...$codes): bool
    {
        foreach ($this->getContributorRole() as $role) {
            if ($role->is(...$codes)) {
                return true;
            }
        }

        return false;
    }

    public function getRoleCodes(): array
    {
        return array_map(
            static fn ($role): string => $role->getCode(),
            $this->getContributorRole(),
        );
    }

    private function firstValue(mixed $value): ?string
    {
        return Value::firstString($value);
    }
}
