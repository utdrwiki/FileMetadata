<?php

namespace MediaWiki\Extension\FileMetadata\Tests;

use MediaWiki\Extension\FileMetadata\FileMetadataDOMProcessor;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Request\FauxRequest;
use MediaWiki\Title\Title;
use MediaWiki\Upload\UploadFromFile;
use MediaWikiIntegrationTestCase;
use Wikimedia\Parsoid\Core\DOMCompat;
use Wikimedia\Parsoid\Ext\ParsoidExtensionAPI;
use Wikimedia\Parsoid\Utils\DOMUtils;

/**
 * @group FileMetadata
 * @group Database
 * @covers \MediaWiki\Extension\FileMetadata\FileMetadataDOMProcessor
 */
class FileMetadataDOMProcessorTest extends MediaWikiIntegrationTestCase {
	public function testAddsFileTitleAsAltTextWhenMissing(): void {
		$this->uploadTestImage();
		$html = $this->parse( '[[File:Example image.png]]' );
		$document = DOMCompat::newDocument( true );
		$dom = DOMUtils::parseHTMLToFragment( $document, "<div>$html</div>" )->firstChild;

		$images = DOMCompat::getElementsByTagName( $dom, 'img' );
		$this->assertCount( 1, $images );
		$this->assertSame( 'Example image.png', DOMCompat::getAttribute( $images[0], 'alt' ), $html );
	}

	public function testDoesNotAddAltTextWhenResourceIsMissing(): void {
		$document = DOMCompat::newDocument( true );
		$dom = DOMUtils::parseHTMLToFragment(
			$document, '<div><img></div>'
		)->firstChild;
		$api = $this->createMock( ParsoidExtensionAPI::class );

		( new FileMetadataDOMProcessor() )->wtPostprocess( $api, $dom, [] );

		$images = DOMCompat::getElementsByTagName( $dom, 'img' );
		$this->assertNull( DOMCompat::getAttribute( $images[0], 'alt' ) );
	}

	public function testPreservesExistingAltText(): void {
		$this->uploadTestImage();
		$html = $this->parse( '[[File:Example image.png|alt=Something]]' );
		$document = DOMCompat::newDocument( true );
		$dom = DOMUtils::parseHTMLToFragment( $document, "<div>$html</div>" )->firstChild;

		$images = DOMCompat::getElementsByTagName( $dom, 'img' );
		$this->assertCount( 1, $images );
		$this->assertSame( 'Something', DOMCompat::getAttribute( $images[0], 'alt' ), $html );
	}

	private function parse( string $wikitext ): string {
		$options = ParserOptions::newFromAnon();
		$options->setUseParsoid();

		return $this->getServiceContainer()->getParsoidParserFactory()->create()->parse(
			$wikitext,
			Title::newFromText( 'FileMetadataTest' ),
			$options,
		)->getContentHolderText();
	}

	private function uploadTestImage(): void {
		$filename = 'Example image.png';
		$filepath = dirname( __DIR__, 5 ) . '/tests/phpunit/data/media/1bit-png.png';
		$tempFile = $this->getNewTempFile();
		file_put_contents( $tempFile, file_get_contents( $filepath ) );

		$request = new FauxRequest( [], true );
		$request->setUpload( 'file', [
			'name' => $filename,
			'type' => 'image/png',
			'tmp_name' => $tempFile,
			'size' => filesize( $tempFile ),
			'error' => '',
		] );

		$user = $this->getTestUser()->getUser();
		$upload = new UploadFromFile( $user );
		$upload->initialize( $filename, $request->getUpload( 'file' ) );
		$this->assertStatusGood( $upload->performUpload( 'test', 'test', false, $user ) );
	}
}
