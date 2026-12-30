<?php
/**
 * Server-side render for the srr/recent-reviews block.
 *
 * @package SRR
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Block default content (unused, this block has no inner content).
 * @var \WP_Block $block      Block instance.
 */

namespace SRR;

echo RecentReviews::render( isset( $attributes['number'] ) ? (int) $attributes['number'] : 5 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
