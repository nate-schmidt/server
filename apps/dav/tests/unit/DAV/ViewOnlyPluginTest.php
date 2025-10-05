<?php
/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-only
 */

namespace OCA\DAV\Tests\Unit\DAV;

use OCA\DAV\Connector\Sabre\Exception\Forbidden;
use OCA\DAV\Connector\Sabre\File as DavFile;
use OCA\DAV\DAV\ViewOnlyPlugin;
use OCP\Files\Folder;
use OCP\Files\Node;
use OCP\Files\Storage\ISharedStorage;
use OCP\IConfig;
use OCP\Share\IAttributes;
use OCP\Share\IShare;
use PHPUnit\Framework\TestCase;
use Sabre\DAV\Server;
use Sabre\DAV\Tree;
use Sabre\HTTP\RequestInterface;

class ViewOnlyPluginTest extends TestCase {

	private ViewOnlyPlugin $plugin;
	private IConfig $config;
	private Folder $userFolder;
	private Server $server;
	private Tree $tree;

	protected function setUp(): void {
		$this->config = $this->createMock(IConfig::class);
		$this->userFolder = $this->createMock(Folder::class);
		$this->server = $this->createMock(Server::class);
		$this->tree = $this->createMock(Tree::class);
		
		$this->plugin = new ViewOnlyPlugin($this->userFolder, $this->config);
		$this->plugin->initialize($this->server);
	}

	public function testCheckViewOnlyWithNonSharedFile() {
		$request = $this->createMock(RequestInterface::class);
		$davNode = $this->createMock(DavFile::class);
		$node = $this->createMock(Node::class);
		$storage = $this->createMock(\OCP\Files\Storage\IStorage::class);

		$request->expects($this->once())
			->method('getPath')
			->willReturn('/test.txt');

		$this->server->expects($this->once())
			->method('getTree')
			->willReturn($this->tree);
		$this->tree->expects($this->once())
			->method('getNodeForPath')
			->with('/test.txt')
			->willReturn($davNode);

		$davNode->expects($this->once())
			->method('getNode')
			->willReturn($node);

		$node->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(ISharedStorage::class)
			->willReturn(false);

		$result = $this->plugin->checkViewOnly($request);
		$this->assertTrue($result);
	}

	public function testCheckViewOnlyWithSharedFileDownloadAllowed() {
		$request = $this->createMock(RequestInterface::class);
		$davNode = $this->createMock(DavFile::class);
		$node = $this->createMock(Node::class);
		$storage = $this->createMock(ISharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$request->expects($this->once())
			->method('getPath')
			->willReturn('/test.txt');

		$this->server->expects($this->once())
			->method('getTree')
			->willReturn($this->tree);
		$this->tree->expects($this->once())
			->method('getNodeForPath')
			->with('/test.txt')
			->willReturn($davNode);

		$davNode->expects($this->once())
			->method('getNode')
			->willReturn($node);

		$node->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(ISharedStorage::class)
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

		$result = $this->plugin->checkViewOnly($request);
		$this->assertTrue($result);
	}

	public function testCheckViewOnlyWithSharedFileDownloadDisabledButViewOnlyAllowed() {
		$request = $this->createMock(RequestInterface::class);
		$davNode = $this->createMock(DavFile::class);
		$node = $this->createMock(Node::class);
		$storage = $this->createMock(ISharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$request->expects($this->once())
			->method('getPath')
			->willReturn('/test.jpg');
		$request->expects($this->once())
			->method('getHeader')
			->with('User-Agent')
			->willReturn('Nextcloud-Preview/1.0');
		$request->expects($this->once())
			->method('getHeader')
			->with('X-NC-Preview')
			->willReturn(null);

		$this->server->expects($this->once())
			->method('getTree')
			->willReturn($this->tree);
		$this->tree->expects($this->once())
			->method('getNodeForPath')
			->with('/test.jpg')
			->willReturn($davNode);

		$davNode->expects($this->once())
			->method('getNode')
			->willReturn($node);

		$node->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$node->expects($this->once())
			->method('getName')
			->willReturn('test.jpg');
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(ISharedStorage::class)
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

		$result = $this->plugin->checkViewOnly($request);
		$this->assertTrue($result);
	}

	public function testCheckViewOnlyWithSharedFileDownloadDisabledAndViewOnlyNotAllowed() {
		$request = $this->createMock(RequestInterface::class);
		$davNode = $this->createMock(DavFile::class);
		$node = $this->createMock(Node::class);
		$storage = $this->createMock(ISharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$request->expects($this->once())
			->method('getPath')
			->willReturn('/test.exe');
		$request->expects($this->once())
			->method('getHeader')
			->with('User-Agent')
			->willReturn('Nextcloud-Preview/1.0');
		$request->expects($this->once())
			->method('getHeader')
			->with('X-NC-Preview')
			->willReturn(null);

		$this->server->expects($this->once())
			->method('getTree')
			->willReturn($this->tree);
		$this->tree->expects($this->once())
			->method('getNodeForPath')
			->with('/test.exe')
			->willReturn($davNode);

		$davNode->expects($this->once())
			->method('getNode')
			->willReturn($node);

		$node->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$node->expects($this->once())
			->method('getName')
			->willReturn('test.exe');
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(ISharedStorage::class)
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

		$this->expectException(Forbidden::class);
		$this->plugin->checkViewOnly($request);
	}

	public function testCheckViewOnlyWithNonPreviewRequest() {
		$request = $this->createMock(RequestInterface::class);
		$davNode = $this->createMock(DavFile::class);
		$node = $this->createMock(Node::class);
		$storage = $this->createMock(ISharedStorage::class);
		$share = $this->createMock(IShare::class);
		$attributes = $this->createMock(IAttributes::class);

		$request->expects($this->once())
			->method('getPath')
			->willReturn('/test.jpg');
		$request->expects($this->once())
			->method('getHeader')
			->with('User-Agent')
			->willReturn('Mozilla/5.0');
		$request->expects($this->once())
			->method('getHeader')
			->with('X-NC-Preview')
			->willReturn(null);

		$this->server->expects($this->once())
			->method('getTree')
			->willReturn($this->tree);
		$this->tree->expects($this->once())
			->method('getNodeForPath')
			->with('/test.jpg')
			->willReturn($davNode);

		$davNode->expects($this->once())
			->method('getNode')
			->willReturn($node);

		$node->expects($this->once())
			->method('getStorage')
			->willReturn($storage);
		$storage->expects($this->once())
			->method('instanceOfStorage')
			->with(ISharedStorage::class)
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

		$this->expectException(Forbidden::class);
		$this->plugin->checkViewOnly($request);
	}
}