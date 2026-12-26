<?php
/**
 * Render the Author Signature block.
 *
 * @package RAN_Author_Signature
 *
 * @var array{signOff?:string,showName?:bool,tint?:bool} $attributes Block attributes.
 * @var WP_Block                                         $block      Block, whose context says which post it's in.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$signature = \RAN\AuthorSignature\Signature::render_for_post( (int) ( $block->context['postId'] ?? get_the_ID() ), $attributes );

if ( '' !== $signature ) {
	printf( '<div %s>%s</div>', get_block_wrapper_attributes(), $signature ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Both are escaped where they're built.
}
