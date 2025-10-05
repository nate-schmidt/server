<?php
/**
 * SPDX-FileCopyrightText: 2022 Nextcloud GmbH and Nextcloud contributors
 * SPDX-FileCopyrightText: 2019 ownCloud GmbH
 * SPDX-License-Identifier: AGPL-3.0-only
 */

namespace OCA\Files_Sharing;

use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\Node;
use OCP\Files\NotFoundException;
use OCP\IConfig;

/**
 * Handles restricting for download of files
 */
class ViewOnly {

	public function __construct(
		private Folder $userFolder,
		private IConfig $config,
	) {
	}

	/**
	 * @param string[] $pathsToCheck
	 * @return bool
	 */
	public function check(array $pathsToCheck): bool {
		// If any of elements cannot be downloaded, prevent whole download
		foreach ($pathsToCheck as $file) {
			try {
				$info = $this->userFolder->get($file);
				if ($info instanceof File) {
					// access to filecache is expensive in the loop
					if (!$this->checkFileInfo($info)) {
						return false;
					}
				} elseif ($info instanceof Folder) {
					// get directory content is rather cheap query
					if (!$this->dirRecursiveCheck($info)) {
						return false;
					}
				}
			} catch (NotFoundException $e) {
				continue;
			}
		}
		return true;
	}

	/**
	 * @param Folder $dirInfo
	 * @return bool
	 * @throws NotFoundException
	 */
	private function dirRecursiveCheck(Folder $dirInfo): bool {
		if (!$this->checkFileInfo($dirInfo)) {
			return false;
		}
		// If any of elements cannot be downloaded, prevent whole download
		$files = $dirInfo->getDirectoryListing();
		foreach ($files as $file) {
			if ($file instanceof File) {
				if (!$this->checkFileInfo($file)) {
					return false;
				}
			} elseif ($file instanceof Folder) {
				return $this->dirRecursiveCheck($file);
			}
		}

		return true;
	}

	/**
	 * @param Node $fileInfo
	 * @return bool
	 * @throws NotFoundException
	 */
	private function checkFileInfo(Node $fileInfo): bool {
		// Restrict view-only to nodes which are shared
		$storage = $fileInfo->getStorage();
		if (!$storage->instanceOfStorage(SharedStorage::class)) {
			return true;
		}

		// Extract extra permissions
		/** @var SharedStorage $storage */
		$share = $storage->getShare();

		// Check whether download-permission was denied (granted if not set)
		$attributes = $share->getAttributes();
		$canDownload = $attributes?->getAttribute('permissions', 'download');

		if ($canDownload === false) {
			// Check if this file type is allowed for view-only access
			return $this->isAllowedForViewOnly($fileInfo);
		}

		return true;
	}

	/**
	 * Check if a file is allowed for view-only access based on its extension
	 *
	 * @param Node $fileInfo
	 * @return bool
	 */
	private function isAllowedForViewOnly(Node $fileInfo): bool {
		// Get allowed view extensions from config
		$allowedExtensions = $this->config->getSystemValue('allowed_view_extensions', [
			'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'tiff',
			'mp4', 'webm', 'ogg', 'avi', 'mov', 'wmv', 'flv',
			'pdf', 'txt', 'md', 'rtf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'
		]);

		// Check if file extension is allowed for view-only
		$fileName = $fileInfo->getName();
		$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
		
		return in_array($extension, $allowedExtensions, true);
	}
}
