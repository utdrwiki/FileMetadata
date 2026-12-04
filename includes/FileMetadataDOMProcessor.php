<?php

namespace MediaWiki\Extension\FileMetadata;

use MediaWiki\Title\Title;
use Wikimedia\Parsoid\DOM\Element;
use Wikimedia\Parsoid\DOM\Node;
use Wikimedia\Parsoid\Ext\DOMProcessor;
use Wikimedia\Parsoid\Ext\DOMUtils;
use Wikimedia\Parsoid\Ext\ParsoidExtensionAPI;
use Wikimedia\Parsoid\Utils\DOMCompat;

class FileMetadataDOMProcessor extends DOMProcessor {
	public function wtPostprocess(
		ParsoidExtensionAPI $api, Node $node, array $opts
	): void {
		'@phan-var Element $node';
		/** @var Element $node */
		$this->addAltAttributes( $node );
	}

	private function addAltAttributes( Element $rootNode ): void {
		foreach ( DOMCompat::getElementsByTagName( $rootNode, 'img' ) as $imgNode ) {
			if ( DOMCompat::getAttribute( $imgNode, 'alt' ) !== null ) {
				continue;
			}
			$resource = DOMCompat::getAttribute( $imgNode, 'resource' );
			if ( $resource === null || $resource === '' ) {
				continue;
			}
			$filePage = rawurldecode( str_replace( './', '', $resource ) );
			$fileTitle = Title::newFromText( $filePage );
			if ( !$fileTitle || !$fileTitle->inNamespace( NS_FILE ) ) {
				// @codeCoverageIgnoreStart
				continue;
				// @codeCoverageIgnoreEnd
			}
			DOMUtils::addAttributes( $imgNode, [
				'alt' => $fileTitle->getText(),
			] );
		}
	}
}
