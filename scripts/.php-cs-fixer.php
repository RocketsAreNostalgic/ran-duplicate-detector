<?php
/**
 * PHP CS Fixer configuration.
 *
 * @package RanDuplicateDetector
 */

use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = Finder::create()
	->exclude( 'vendor' )
	->exclude( 'node_modules' )
	->in( dirname( __DIR__ ) );

return ( new PhpCsFixer\Config() )
	->setParallelConfig( ParallelConfigFactory::detect() )
	->setRules(
		array(
			'line_ending'                     => true,
			'no_trailing_whitespace'          => true,
			'no_trailing_whitespace_in_comment' => true,
			'single_quote'                    => true,
			'array_syntax'                    => array( 'syntax' => 'long' ),
			'concat_space'                    => array( 'spacing' => 'one' ),
		)
	)
	->setIndent( "\t" )
	->setLineEnding( "\n" )
	->setUsingCache( true )
	->setCacheFile( '.php-cs-fixer.cache' )
	->setFinder( $finder );
