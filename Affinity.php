<?php

/**
 * SPDX-FileCopyrightText: 2021 uetchy (uechi.io)
 * SPDX-FileCopyrightText: 2026 nextcloud-preview-affinity contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Preview provider for Affinity Photo (.afphoto), Designer (.afdesign), Publisher (.afpub).
 * Extracts embedded PNG thumbnail from the binary file.
 *
 * Requires "Save thumbnails with documents" in Affinity: Edit > Settings > General
 *
 * Inspired by: https://uechi.io/blog/affinity-thumbnail/
 */
namespace OC\Preview;

use OCP\Files\File;
use OCP\IImage;
use OCP\Server;
use Psr\Log\LoggerInterface;

class Affinity extends ProviderV2 {
	public function getMimeType(): string {
		// Affinity 2: .afphoto / .afdesign / .afpub  →  application/x-affinity-{photo,design,publisher}
		// Affinity 3: .af (unified format)           →  application/x-affinity
		return '/application\/x-affinity(?:-(?:photo|design|publisher))?/';
	}

	public function getThumbnail(File $file, int $maxX, int $maxY): ?IImage {
		$fileName = $this->getLocalFile($file);
		if ($fileName === false) {
			Server::get(LoggerInterface::class)->error(
				'Failed to get local file for Affinity preview: ' . $file->getPath(),
				['app' => 'core']
			);
			return null;
		}

		$handle = fopen($fileName, 'rb');
		if ($handle === false) {
			$this->cleanTmpFiles();
			return null;
		}

		$contents = stream_get_contents($handle);
		fclose($handle);
		$this->cleanTmpFiles();

		$start = strrpos($contents, "\x89PNG");
		if ($start === false) {
			return null;
		}
		$end = strrpos($contents, "IEND", $start);
		if ($end === false) {
			return null;
		}
		$pngData = substr($contents, $start, $end - $start + 8);

		$image = new \OCP\Image();
		if (method_exists($image, 'loadFromData')) {
			$image->loadFromData($pngData);
		} else {
			$tmpPath = Server::get(\OCP\ITempManager::class)->getTemporaryFile();
			if ($tmpPath === false) {
				return null;
			}
			file_put_contents($tmpPath, $pngData);
			$image->loadFromFile($tmpPath);
			@unlink($tmpPath);
		}

		if (!$image->valid()) {
			return null;
		}

		$image->scaleDownToFit($maxX, $maxY);
		return $image;
	}
}
