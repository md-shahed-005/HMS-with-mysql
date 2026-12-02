<?php

namespace App\Support;

/**
 * Sidebar links added by modules.
 *
 * `label` and `group` may be translation keys; the menu translates them when
 * it renders, because the request locale is not known yet when providers boot.
 * `icon` is the `d` attribute of a 24×24 outline SVG path.
 * `active` is one route pattern or a list of them that highlight the link.
 */
class MenuRegistry
{
    public const DEFAULT_GROUP = 'Modules';

    /** @var list<array{label: string, route: string, permission?: string, active?: string|list<string>, group?: string, icon?: string}> */
    private array $items = [];

    /** @param array{label: string, route: string, permission?: string, active?: string|list<string>, group?: string, icon?: string} $item */
    public function add(array $item): void
    {
        $this->items[] = $item;
    }

    /** @return list<array{label: string, route: string, permission?: string, active?: string|list<string>, group?: string, icon?: string}> */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Items grouped by their heading, in the order the groups were first added.
     *
     * @return array<string, list<array{label: string, route: string, permission?: string, active?: string|list<string>, group?: string, icon?: string}>>
     */
    public function grouped(): array
    {
        $groups = [];

        foreach ($this->items as $item) {
            $groups[$item['group'] ?? self::DEFAULT_GROUP][] = $item;
        }

        return $groups;
    }
}
