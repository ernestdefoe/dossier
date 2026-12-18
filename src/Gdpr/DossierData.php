<?php

namespace ErnestDefoe\Dossier\Gdpr;

use ErnestDefoe\Dossier\Dossier;
use ErnestDefoe\Dossier\Entry;
use ErnestDefoe\Dossier\Forget;
use ErnestDefoe\Dossier\Storage\Images;
use Flarum\Gdpr\Data\Type;

/**
 * A member's dossier in a flarum/gdpr data export, and gone when they are
 * erased or anonymised (a profile is about its owner: nothing is worth keeping
 * under no name). Registered only while flarum/gdpr is enabled.
 *
 * flarum/gdpr builds each Type with `new` and fixed arguments, so Dossier's
 * own services are resolved here, as core's Assets type resolves its uploader.
 */
class DossierData extends Type
{
    public static function dataType(): string
    {
        return 'Dossier';
    }

    public static function exportDescription(): string
    {
        return self::staticTranslator()->trans('ernestdefoe-dossier.lib.gdpr.export');
    }

    public static function anonymizeDescription(): string
    {
        return self::staticTranslator()->trans('ernestdefoe-dossier.lib.gdpr.erase');
    }

    public static function deleteDescription(): string
    {
        return self::staticTranslator()->trans('ernestdefoe-dossier.lib.gdpr.erase');
    }

    /** Two queries, however much the dossier holds; the pictures come from Dossier's disk. */
    public function export(): ?array
    {
        $dossier = Dossier::query()->find($this->user->id);
        $entries = Entry::query()
            ->leftJoin('dossier_skills', 'dossier_skills.id', '=', 'dossier_entries.skill_id')
            ->where('dossier_entries.user_id', $this->user->id)
            ->orderBy('dossier_entries.section')
            ->orderBy('dossier_entries.position')
            ->orderBy('dossier_entries.id')
            ->get(['dossier_entries.*', 'dossier_skills.name as skill_name']);

        if (! $dossier && $entries->isEmpty()) {
            return null;
        }

        $images = resolve(Images::class);
        $files = [];
        $list = [];

        foreach ($entries as $entry) {
            $picture = null;
            $bytes = $images->contents($entry->image);

            if ($bytes !== null) {
                $picture = "dossier/certificates/{$entry->id}.webp";
                $files[] = [$picture => $bytes];
            }

            $list[] = array_filter([
                'section' => $entry->section,
                'skill' => $entry->getAttribute('skill_name'),
                'picture' => $picture,
            ]) + $entry->data + ['created_at' => $entry->created_at?->toIso8601String(), 'updated_at' => $entry->updated_at?->toIso8601String()];
        }

        $profile = $dossier ? [
            'headline' => $dossier->headline,
            'role' => $dossier->role,
            'bio' => $dossier->bio,
            'specializations' => $dossier->specializations ?? [],
            'interests' => $dossier->interests ?? [],
            'open_to' => $dossier->open_to ?? [],
            'visibility' => $dossier->visibilities(),
            'pinned_builds' => $dossier->pinned_builds ?? [],
            'hidden_certificates' => $dossier->hidden_certificates ?? [],
            'updated_at' => $dossier->updated_at?->toIso8601String(),
        ] : null;

        return [
            ['dossier/profile.json' => $this->encodeForExport(['profile' => $profile, 'entries' => $list])],
            ...$files,
        ];
    }

    public function anonymize(): void
    {
        resolve(Forget::class)->member($this->user);
    }

    public function delete(): void
    {
        resolve(Forget::class)->member($this->user);
    }
}
