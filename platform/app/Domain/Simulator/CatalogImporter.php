<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use InvalidArgumentException;

/**
 * Kopira `shared/scenarios` i `shared/rulesets` iz repoa simulatora u seed katalog Vozacke i pise `manifest.json`
 * (izvor, commit, SHA-256 po fajlu). Fajlovi se kopiraju bajt po bajt; nikad se ne uredjuju rucno.
 */
final class CatalogImporter
{
    /** @return array{files: int, manifest: string} */
    public function import(string $sharedDir, string $targetDir, string $sourceRepo, string $sourceCommit): array
    {
        $sharedDir = rtrim($sharedDir, '/');
        $targetDir = rtrim($targetDir, '/');
        $files = [];
        foreach (['scenarios', 'rulesets'] as $folder) {
            $found = glob($sharedDir.'/'.$folder.'/*.json') ?: [];
            if ($found === []) {
                throw new InvalidArgumentException("No JSON files in {$sharedDir}/{$folder}.");
            }
            sort($found);
            if (! is_dir($targetDir.'/'.$folder)) {
                mkdir($targetDir.'/'.$folder, 0775, true);
            }
            foreach ($found as $file) {
                $relative = $folder.'/'.basename($file);
                if (preg_match('/\.v\d+\.json$/', $relative) !== 1) {
                    throw new InvalidArgumentException("Catalog file name needs a .vN suffix: {$relative}");
                }
                if (! copy($file, $targetDir.'/'.$relative)) {
                    throw new InvalidArgumentException("Could not copy {$relative}.");
                }
                $files[$relative] = ['sha256' => (string) hash_file('sha256', $file), 'bytes' => (int) filesize($file)];
            }
            // Fajl koji u izvoru vise ne postoji ne ostaje u seedu.
            foreach (glob($targetDir.'/'.$folder.'/*.json') ?: [] as $old) {
                if (! isset($files[$folder.'/'.basename($old)])) {
                    unlink($old);
                }
            }
        }

        $manifest = [
            'note' => 'GENERISANO komandom simulator:catalog-import iz repoa simulatora; ne uredjivati rucno (kontrolni zbirovi se provjeravaju pri ucitavanju).',
            'source' => ['repo' => $sourceRepo, 'commit' => $sourceCommit, 'paths' => ['shared/scenarios', 'shared/rulesets']],
            'files' => $files,
        ];
        $path = $targetDir.'/manifest.json';
        file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        return ['files' => count($files), 'manifest' => $path];
    }
}
