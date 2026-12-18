<?php

namespace ErnestDefoe\Dossier\Tests\integration;

/**
 * Byte-for-byte answers recorded from Dossier 1.7.1, so a refactor can prove it
 * changed nothing a reader or an editor receives. Record again only on purpose:
 * DOSSIER_SNAPSHOT=write composer test.
 */
trait Snapshots
{
    /** @param list<int|null> $viewers */
    protected function assertDossierSnapshot(string $name, array $viewers, int $owner = 3): void
    {
        $answers = [];

        foreach ($viewers as $as) {
            $response = $this->send($this->request('GET', "/api/dossiers/$owner", $as ? ['authenticatedAs' => $as] : []));
            $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
            $answers[$as === null ? 'guest' : "user $as"] = (string) $response->getBody();
        }

        $file = __DIR__."/../fixtures/snapshots/$name.json";
        $recorded = json_encode($answers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

        if (getenv('DOSSIER_SNAPSHOT') === 'write') {
            file_put_contents($file, $recorded);
        }

        $this->assertFileExists($file, 'Record the snapshot first: DOSSIER_SNAPSHOT=write composer test');
        $this->assertSame(file_get_contents($file), $recorded, "The dossier answers differ from the recorded $name snapshot.");
    }
}
