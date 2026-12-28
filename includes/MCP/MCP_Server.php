<?php
/**
 * MCP Server.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use Pressidium\WP\CookieConsent\Hooks\Actions;
use Pressidium\WP\CookieConsent\Hooks\Filters;
use Pressidium\WP\CookieConsent\Logging\Logger;

use WP_Error;

use Exception;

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
 * We don't bundle the MCP adapter. The server is only created when the
 * MCP Adapter plugin is active, which fires the `mcp_adapter_init` action.
 *
 * @link https://wordpress.org/plugins/mcp-adapter/
 *
 * @since 2.0.0
 */
final class MCP_Server implements Actions, Filters {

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
     * @var string Name of the MCP adapter class.
     */
    const ADAPTER_CLASS = 'WP\\MCP\\Core\\McpAdapter';

    /**
     * @var string Name of the MCP adapter's HTTP transport class.
     */
    const HTTP_TRANSPORT_CLASS = 'WP\\MCP\\Transport\\HttpTransport';

    /**
     * @var string Name of the MCP adapter's name sanitizer class.
     */
    const NAME_SANITIZER_CLASS = 'WP\\MCP\\Domain\\Utils\\McpNameSanitizer';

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
     * Whether the MCP adapter is available.
     *
     * The MCP Adapter plugin provides it, but other plugins may bundle it too.
     *
     * @return bool
     */
    public static function is_adapter_available(): bool {
        return class_exists( self::ADAPTER_CLASS );
    }

    /**
     * Whether the current user can execute the given ability.
     *
     * We check the permission without any input, since we don't have one
     * yet when authenticating the request or listing the tools.
     *
     * @param Ability $ability Ability to check.
     *
     * @return bool
     */
    private function can_access_ability( Ability $ability ): bool {
        return $ability->has_permission( array() ) === true;
    }

    /**
     * Whether the current user can access the MCP server.
     *
     * Passed as the transport permission callback, so users that cannot
     * execute any of our abilities are denied access to the server.
     *
     * @return bool
     */
    public function can_access_server(): bool {
        foreach ( $this->abilities_manager->get_abilities() as $ability ) {
            if ( $this->can_access_ability( $ability ) ) {
                // The user can execute at least one ability, so they can access the server
                return true;
            }
        }

        return false;
    }

    /**
     * Register the server with the MCP adapter.
     *
     * Hooked to `mcp_adapter_init`. The parameter is intentionally not
     * type-hinted, since the MCP adapter is an optional dependency.
     *
     * @param mixed $adapter The MCP adapter singleton that fired the action.
     *
     * @return void
     */
    public function register( $adapter ): void {
        if ( $this->is_registered || ! is_a( $adapter, self::ADAPTER_CLASS ) ) {
            // Already registered, or not fired by the MCP adapter
            return;
        }

        /*
         * The error handler implements an interface of the MCP adapter,
         * so we only load it here, where the adapter is guaranteed to be available.
         */
        MCP_Error_Handler::set_logger( $this->logger );

        try {
            $result = $adapter->create_server(
                self::SERVER_ID,
                self::REST_NAMESPACE,
                self::REST_ROUTE,
                'Pressidium Cookie Consent',
                // phpcs:ignore Generic.Files.LineLength
                __( 'Manage cookie banner settings, declared cookies, and translations.', 'pressidium-cookie-consent' ),
                defined( 'Pressidium\\WP\\CookieConsent\\VERSION' ) ? \Pressidium\WP\CookieConsent\VERSION : '0.0.0',
                array( self::HTTP_TRANSPORT_CLASS ),
                MCP_Error_Handler::class,
                null,
                $this->abilities_manager->get_ability_ids(), // abilities to expose as tools
                array(),
                array(),
                array( $this, 'can_access_server' )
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
     * Return the MCP tool name of the given ability.
     *
     * Uses the MCP adapter's name sanitizer, so the names match
     * the ones the adapter generated when registering the tools.
     *
     * @param Ability $ability Ability to get the tool name of.
     *
     * @return string|null Tool name, or `null` if the adapter could not generate one.
     */
    private function get_tool_name( Ability $ability ): ?string {
        $sanitizer_class = self::NAME_SANITIZER_CLASS;
        $tool_name       = $sanitizer_class::sanitize_name( $ability->get_id() );

        return is_string( $tool_name ) ? $tool_name : null;
    }

    /**
     * Hide the tools the current user cannot execute from our server's tools list.
     *
     * Hooked to `mcp_adapter_tools_list`, which every MCP server applies.
     * The parameters are not type-hinted, since the MCP adapter is an optional dependency.
     *
     * @param mixed $tools  Tool records to list.
     * @param mixed $server MCP server the tools belong to.
     *
     * @return mixed
     */
    public function filter_tools_list( $tools, $server ) {
        $is_our_server = is_object( $server )
            && method_exists( $server, 'get_server_id' )
            && $server->get_server_id() === self::SERVER_ID;

        if ( ! $is_our_server || ! is_array( $tools ) ) {
            return $tools;
        }

        $accessible_tool_names = array();

        foreach ( $this->abilities_manager->get_abilities() as $ability ) {
            if ( $this->can_access_ability( $ability ) ) {
                $accessible_tool_names[] = $this->get_tool_name( $ability );
            }
        }

        return array_values(
            array_filter(
                $tools,
                function ( $tool ) use ( $accessible_tool_names ) {
                    return is_object( $tool )
                        && method_exists( $tool, 'getName' )
                        && in_array( $tool->getName(), $accessible_tool_names, true );
                }
            )
        );
    }

    /**
     * Return the actions to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_actions(): array {
        return array(
            'mcp_adapter_init' => array( 'register' ),
        );
    }

    /**
     * Return the filters to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_filters(): array {
        return array(
            'mcp_adapter_tools_list' => array( 'filter_tools_list', 10, 2 ),
        );
    }

}
