<?php
/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-only
 */

namespace OCA\Files_Sharing\Tests\Lib;

use OCA\Files_Sharing\SharedStorage;
use OCA\Files_Sharing\ViewOnly;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\Node;
use OCP\Files\NotFoundException;
use OCP\IConfig;
use OCP\Share\IAttributes;
use OCP\Share\IShare;
use PHPUnit\Framework\TestCase;

class ViewOnlyTest extends TestCase {

	private ViewOnly $viewOnly;
	private IConfig $config;
	private Folder $userFolder;

	protected function setUp(): void {
		$this->config = $this->createMock(IConfig::class);
		$this->userFolder = $this->createMock(Folder::class);
		$this->viewOnly = new ViewOnly($this->userFolder, $this->config);
	}

	public function testCheckWithNonSharedFile() {
		$file = $this->createMock(File::class);
		$storage = $this->createMock(\OCP\Files\Storage\IStorage::class);
		$file->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(SharedStorage::class)
			->willReturn(false);

		$this->userFolder->expects($this->once())
			->method('get')
			->with('test.txt')
			->willReturn($file);

		$result = $this->viewOnly->check(['test.txt']);
		$this->assertTrue($result);
	}

	public function testCheckWithSharedFileDownloadAllowed() {
		$file = $this->createMock(File::class);
		$storage = $this->createMock(SharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$file->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(SharedStorage::class)
			->willReturn(true);
		$storage->expects($this->once())
			->method('getShare')
			->willReturn($share);
		$share->expects($this->once())
			->method('getAttributes')
			->willReturn($attributes);
		$attributes->expects($this->once())
			->method('getAttribute')
			->with('permissions', 'download')
			->willReturn(true);

		$this->userFolder->expects($this->once())
			->method('get')
			->with('test.txt')
			->willReturn($file);

		$result = $this->viewOnly->check(['test.txt']);
		$this->assertTrue($result);
	}

	public function testCheckWithSharedFileDownloadDisabledButViewOnlyAllowed() {
		$file = $this->createMock(File::class);
		$storage = $this->createMock(SharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$file->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$file->expects($this->once())
			->method('getName')
			->willReturn('test.jpg');
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(SharedStorage::class)
			->willReturn(true);
		$storage->expects($this->once())
			->method('getShare')
			->willReturn($share);
		$share->expects($this->once())
			->method('getAttributes')
			->willReturn($attributes);
		$attributes->expects($this->once())
			->method('getAttribute')
			->with('permissions', 'download')
			->willReturn(false);

		$this->config->expects($this->once())
			->method('getSystemValue')
			->with('allowed_view_extensions', $this->isType('array'))
			->willReturn(['jpg', 'png', 'pdf']);

		$this->userFolder->expects($this->once())
			->method('get')
			->with('test.jpg')
			->willReturn($file);

		$result = $this->viewOnly->check(['test.jpg']);
		$this->assertTrue($result);
	}

	public function testCheckWithSharedFileDownloadDisabledAndViewOnlyNotAllowed() {
		$file = $this->createMock(File::class);
		$storage = $this->createMock(SharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$file->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$file->expects($this->once())
			->method('getName')
			->willReturn('test.exe');
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(SharedStorage::class)
			->willReturn(true);
		$storage->expects($this->once())
			->method('getShare')
			->willReturn($share);
		$share->expects($this->once())
			->method('getAttributes')
			->willReturn($attributes);
		$attributes->expects($this->once())
			->method('getAttribute')
			->with('permissions', 'download')
			->willReturn(false);

		$this->config->expects($this->once())
			->method('getSystemValue')
			->with('allowed_view_extensions', $this->isType('array'))
			->willReturn(['jpg', 'png', 'pdf']);

		$this->userFolder->expects($this->once())
			->method('get')
			->with('test.exe')
			->willReturn($file);

		$result = $this->viewOnly->check(['test.exe']);
		$this->assertFalse($result);
	}

	public function testCheckWithFolder() {
		$folder = $this->createMock(Folder::class);
		$file = $this->createMock(File::class);
		$storage = $this->createMock(\OCP\Files\Storage\IStorage::class);

		$folder->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(SharedStorage::class)
			->willReturn(false);
		$folder->expects($this->once())
			->method('getDirectoryListing')
			->willReturn([$file]);
		$file->expects($this->once())
			->method('getStorage')
			->willReturn($storage);

		$this->userFolder->expects($this->once())
			->method('get')
			->with('test/')
			->willReturn($folder);

		$result = $this->viewOnly->check(['test/']);
		$this->assertTrue($result);
	}

	public function testCheckWithNotFoundFile() {
		$this->userFolder->expects($this->once())
			->method('get')
			->with('nonexistent.txt')
			->willThrowException(new NotFoundException());

		$result = $this->viewOnly->check(['nonexistent.txt']);
		$this->assertTrue($result);
	}
}
