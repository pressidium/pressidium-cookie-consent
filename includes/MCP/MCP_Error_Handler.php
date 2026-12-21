<?php
/**
 * MCP Error Handler.
 *
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use Pressidium\WP\CookieConsent\Logging\Logger;

use WP\MCP\Infrastructure\ErrorHandling\Contracts\McpErrorHandlerInterface;

use Exception;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Forward errors of the MCP adapter to our logger.
 *
 * The MCP adapter instantiates error handlers by their class name, without
 * any constructor arguments, so the logger has to be set via `set_logger()`
 * before the MCP server is created.
 *
 * This class implements an interface of the MCP adapter, so it must only be
 * loaded when the adapter is available (i.e. when the adapter loads it).
 *
 * @since 2.0.0
 */
final class MCP_Error_Handler implements McpErrorHandlerInterface {

    /**
     * @var Logger|null `Logger` instance.
     */
    private static ?Logger $logger = null;

    /**
     * Set the logger to forward errors to.
     *
     * @param Logger $logger `Logger` instance.
     *
     * @return void
     */
    public static function set_logger( Logger $logger ): void {
        self::$logger = $logger;
    }

    /**
     * Log an error of the MCP adapter.
     *
     * @param string              $message Error message.
     * @param array<mixed, mixed> $context Additional context.
     * @param string              $type    Error type (e.g. `error`, `warning`, `info`).
     *
     * @return void
     */
    public function log( string $message, array $context = array(), string $type = 'error' ): void {
        if ( is_null( self::$logger ) ) {
            return;
        }

        // Fall back to `error` for types that are not log levels
        $level = array_key_exists( $type, Logger::LEVELS ) ? $type : 'error';

        $log_message = sprintf( 'MCP: %s', $message );

        if ( ! empty( $context ) ) {
            $log_message .= sprintf( ' | Context: %s', wp_json_encode( $context ) );
        }

        try {
            self::$logger->log( $level, $log_message );
        } catch ( Exception $exception ) {
            // Never let logging break MCP requests
            return;
        }
    }

}
