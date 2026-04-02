<?php

declare(strict_types=1);

/**
 * Idempotently register the Affinity preview provider in Nextcloud core PreviewManager.
 *
 * Run during Docker image build against /usr/src/nextcloud (before the app volume exists).
 *
 * @license AGPL-3.0-or-later
 */

$target = '/usr/src/nextcloud/lib/private/PreviewManager.php';
$source = @file_get_contents($target);
if ($source === false) {
	fwrite(STDERR, "Failed to read {$target}\n");
	exit(1);
}

if (strpos($source, "Preview\\Affinity::class") !== false) {
	echo "Affinity provider already registered, skipping patch.\n";
	exit(0);
}

$anchor = "\t\t\$this->registerCoreProvider(Preview\\Krita::class, '/application\\/x-krita/');";
$insertion = $anchor . "\n"
	. "\t\t\$this->registerCoreProvider(Preview\\Affinity::class, '/application\\/x-affinity-(?:photo|design|publisher)/');";

if (strpos($source, $anchor) === false) {
	fwrite(STDERR, "Patch anchor not found in PreviewManager.php (Nextcloud version mismatch?)\n");
	exit(1);
}

$patched = str_replace($anchor, $insertion, $source, $count);
if ($count !== 1) {
	fwrite(STDERR, "Expected exactly one anchor match, got {$count}\n");
	exit(1);
}

$result = @file_put_contents($target, $patched);
if ($result === false) {
	fwrite(STDERR, "Failed to write patched PreviewManager.php\n");
	exit(1);
}

echo "PreviewManager patched: Affinity provider registered.\n";
