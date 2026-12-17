<?php
/**
 * Shared MCP Error Handler.
 *
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use WP\MCP\Infrastructure\ErrorHandling\Contracts\McpErrorHandlerInterface;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Forward errors of a shared (unprefixed) MCP adapter to our logger.
 *
 * Used when another plugin ships the MCP adapter and we register our server
 * with theirs, since their adapter only accepts error handlers implementing
 * their own (unprefixed) interface.
 *
 * Only load this class when the shared MCP adapter is available,
 * since the interface it implements would not exist otherwise.
 *
 * @since 2.0.0
 */
final class Shared_MCP_Error_Handler extends MCP_Error_Handler implements McpErrorHandlerInterface {

}
