<?php
/**
 * MCP Server.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use Pressidium\WP\CookieConsent\Hooks\Actions;
use Pressidium\WP\CookieConsent\Logging\Logger;

use Pressidium\WP\CookieConsent\Dependencies\WP\MCP\Core\McpAdapter;

use WP_Error;

use ReflectionException;
use ReflectionClass;
use Exception;

use const Pressidium\WP\CookieConsent\PLUGIN_DIR;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * MCP_Server class.
 *
 * Create the plugin's dedicated MCP server.
 *
 * The server is exposed at `/wp-json/pressidium-cookie-consent/v1/mcp` and
 * publishes every ability collected by `Abilities_Manager` as an MCP tool.
 *
 * @since 2.0.0
 */
final class MCP_Server implements Actions {

    /**
     * @var string Unique server id.
     */
    const SERVER_ID = 'pressidium-cookie-consent';

    /**
     * @var string REST route namespace.
     */
    const REST_NAMESPACE = 'pressidium-cookie-consent/v1';

    /**
     * @var string REST route under the namespace.
     */
    const REST_ROUTE = 'mcp';

    /**
     * @var string Name of the (unprefixed) MCP adapter class other plugins may share.
     */
    const SHARED_ADAPTER_CLASS = 'WP\\MCP\\Core\\McpAdapter';

    /**
     * @var string|null Name of the MCP adapter class we register our server with,
     *                  or `null` if the MCP adapter has not been booted.
     */
    private ?string $adapter_class = null;

    /**
     * @var bool Whether our server has been registered.
     */
    private bool $is_registered = false;

    /**
     * @var Abilities_Manager `Abilities_Manager` instance.
     */
    private Abilities_Manager $abilities_manager;

    /**
     * @var Logger `Logger` instance.
     */
    private Logger $logger;

    /**
     * MCP_Server constructor.
     *
     * @param Abilities_Manager $abilities_manager
     * @param Logger            $logger
     */
    public function __construct( Abilities_Manager $abilities_manager, Logger $logger ) {
        $this->abilities_manager = $abilities_manager;
        $this->logger            = $logger;
    }

    /**
     * Whether another plugin ships an (unprefixed) MCP adapter we can share.
     *
     * Our own `vendor/` directory also contains the unprefixed adapter during
     * development (it is a dev dependency, wrapped via Mozart), so we ignore it.
     *
     * @return bool
     */
    private function is_shared_adapter_available(): bool {
        if ( ! class_exists( self::SHARED_ADAPTER_CLASS ) ) {
            return false;
        }

        try {
            $file_name = ( new ReflectionClass( self::SHARED_ADAPTER_CLASS ) )->getFileName();
        } catch ( ReflectionException $exception ) {
            return false;
        }

        if ( $file_name === false ) {
            return false;
        }

        $is_bundled_with_our_plugin = strpos( wp_normalize_path( $file_name ), wp_normalize_path( PLUGIN_DIR ) ) === 0;

        return ! $is_bundled_with_our_plugin;
    }

    /**
     * Boot the MCP adapter.
     *
     * If another plugin (or the standalone MCP Adapter plugin) ships the
     * adapter, we use theirs, so only one adapter runs on the site.
     * Otherwise, we boot the copy we bundle, which is namespaced via Mozart.
     *
     * Both copies fire the same global `mcp_adapter_init` action, so booting
     * ours next to another one would pass our (prefixed) adapter to callbacks
     * type-hinted against theirs, and vice versa, causing a `TypeError`.
     *
     * @link https://github.com/WordPress/mcp-adapter/blob/v0.5.0/README.md#using-mcp-adapter-in-your-plugin
     *
     * @return void
     */
    public function boot_adapter(): void {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            // Abilities API is not available, we are probably running on a version prior to 6.9
            return;
        }

        // Check if the MCP adapter is available
        $adapter_class = $this->is_shared_adapter_available() ? self::SHARED_ADAPTER_CLASS : McpAdapter::class;

        if ( ! class_exists( $adapter_class ) ) {
            // Handle missing dependency
            $this->logger->error( sprintf( 'MCP adapter class "%s" not found', $adapter_class ) );
            return;
        }

        $this->adapter_class = $adapter_class;

        // Initialize the adapter
        $adapter_class::instance();
    }

    /**
     * Return the name of a class that ships with the MCP adapter we use.
     *
     * We have to pass classes from the same copy of the adapter to `create_server()`,
     * since it validates them against its own interfaces.
     *
     * @param string $relative_class_name Class name relative to the adapter's root namespace.
     *
     * @return string
     */
    private function get_adapter_class_name( string $relative_class_name ): string {
        $root_namespace = substr( (string) $this->adapter_class, 0, -strlen( 'Core\\McpAdapter' ) );

        return $root_namespace . $relative_class_name;
    }

    /**
     * Register the server with the MCP adapter.
     *
     * Hooked to `mcp_adapter_init`, which other copies of the adapter fire too,
     * so the parameter is intentionally not type-hinted.
     *
     * @param mixed $adapter The MCP adapter singleton that fired the action.
     *
     * @return void
     */
    public function register( $adapter ): void {
        if ( $this->is_registered || is_null( $this->adapter_class ) || ! $adapter instanceof $this->adapter_class ) {
            // Already registered, adapter not booted by us, or fired by another copy of the adapter
            return;
        }

        try {
            $result = $adapter->create_server(
                self::SERVER_ID,
                self::REST_NAMESPACE,
                self::REST_ROUTE,
                'Pressidium Cookie Consent',
                // phpcs:ignore Generic.Files.LineLength
                __( 'Manage cookie banner settings, declared cookies, and translations.', 'pressidium-cookie-consent' ),
                defined( 'Pressidium\\WP\\CookieConsent\\VERSION' ) ? \Pressidium\WP\CookieConsent\VERSION : '0.0.0',
                array( $this->get_adapter_class_name( 'Transport\\HttpTransport' ) ),
                $this->get_adapter_class_name( 'Infrastructure\\ErrorHandling\\ErrorLogMcpErrorHandler' ),
                null,
                $this->abilities_manager->get_ability_ids() // abilities to expose as tools
            );

            $this->is_registered = ! ( $result instanceof WP_Error );

            if ( $result instanceof WP_Error ) {
                $this->logger->error(
                    sprintf(
                        'Failed to create MCP server "%s": %s',
                        self::SERVER_ID,
                        $result->get_error_message()
                    )
                );
            }
        } catch ( Exception $exception ) {
            $this->logger->log_exception( $exception );
        }
    }

    /**
     * Return the actions to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_actions(): array {
        return array(
            'init'             => array( 'boot_adapter' ),
            'mcp_adapter_init' => array( 'register' ),
        );
    }

}
