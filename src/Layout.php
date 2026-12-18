<?php

namespace ErnestDefoe\Dossier;

use Flarum\Settings\SettingsRepositoryInterface;

/**
 * Where the admin put each module: the profile's main column, its sidebar, or
 * hidden. Hidden keeps the module's data; it is only left out of every answer.
 * A module the setting doesn't name (a fresh install, or one added since)
 * goes at the end of the main column, so nothing ever disappears by accident.
 *
 * Stored as {"v":1,"main":[…],"sidebar":[…],"hidden":[…]} in one setting.
 */
class Layout
{
    public const KEY = 'ernestdefoe-dossier.layout';

    public const ZONES = ['main', 'sidebar'];

    /** Every module, in its default place: the built-in sections, then the custom fields. */
    public const MODULES = [...Visibility::SECTIONS, 'fields'];

    /** @var array{main: list<string>, sidebar: list<string>, hidden: list<string>}|null */
    private ?array $zones = null;

    public function __construct(protected SettingsRepositoryInterface $settings)
    {
    }

    /** @return array{main: list<string>, sidebar: list<string>, hidden: list<string>} */
    public function zones(): array
    {
        return $this->zones ??= self::normalize($this->settings->get(self::KEY));
    }

    public function shown(string $module): bool
    {
        return ! in_array($module, $this->zones()['hidden'], true);
    }

    /**
     * For the forum's payload: the zones in order, hidden modules left out.
     *
     * @return array{main: list<string>, sidebar: list<string>}
     */
    public function __invoke(mixed $raw): array
    {
        $zones = self::normalize($raw);

        return ['main' => $zones['main'], 'sidebar' => $zones['sidebar']];
    }

    /**
     * Every known module exactly once: unknown keys and repeats are dropped,
     * missing ones appended to the main column.
     *
     * @param list<string> $modules the modules that exist, in their default order
     * @return array{main: list<string>, sidebar: list<string>, hidden: list<string>}
     */
    public static function normalize(mixed $raw, array $modules = self::MODULES): array
    {
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $decoded = is_array($decoded) ? $decoded : [];
        $placed = [];
        $zones = ['main' => [], 'sidebar' => [], 'hidden' => []];

        foreach (['hidden', ...self::ZONES] as $zone) {
            foreach (is_array($decoded[$zone] ?? null) ? $decoded[$zone] : [] as $key) {
                if (is_string($key) && in_array($key, $modules, true) && ! isset($placed[$key])) {
                    $placed[$key] = true;
                    $zones[$zone][] = $key;
                }
            }
        }

        foreach ($modules as $key) {
            if (! isset($placed[$key])) {
                $zones['main'][] = $key;
            }
        }

        return $zones;
    }
}
