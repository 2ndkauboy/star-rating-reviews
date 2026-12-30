<?php
/**
 * Server-side render for the srr/rating-summary block.
 *
 * @package SRR
 *
 * @var array  $attributes Block attributes.
 * @var string $content    Block default content (unused, this block has no inner content).
 * @var \WP_Block $block   Block instance.
 */

namespace SRR;

echo RatingSummary::render( isset( $attributes['postId'] ) ? (int) $attributes['postId'] : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
