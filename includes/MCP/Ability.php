<?php
/**
 * Ability interface.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Ability registered via the WordPress Abilities API.
 *
 * Implementations are stateless wrappers around plugin services.
 * `Abilities_Manager` builds the arguments for `wp_register_ability()`
 * from the methods declared here, so concrete classes never need to call
 * `wp_register_ability()` themselves.
 *
 * @since 2.0.0
 */
interface Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string;

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string;

    /**
     * Return a description of what the ability does.
     *
     * MCP clients show this to the model, so it should explain when to use the ability.
     *
     * @return string
     */
    public function get_description(): string;

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array;

    /**
     * Return the JSON schema of the payload `execute()` returns.
     *
     * @return array<string, mixed>
     */
    public function get_output_schema(): array;

    /**
     * Whether the ability only reads data, without modifying anything.
     *
     * @return bool
     */
    public function is_readonly(): bool;

    /**
     * Whether the ability may perform destructive updates (e.g. delete data).
     *
     * Only meaningful for abilities that are not read-only.
     *
     * @return bool
     */
    public function is_destructive(): bool;

    /**
     * Whether calling the ability repeatedly with the same input has no additional effect.
     *
     * @return bool
     */
    public function is_idempotent(): bool;

    /**
     * Whether the ability should be exposed through the REST API.
     *
     * @return bool
     */
    public function should_show_in_rest(): bool;

    /**
     * Return the MCP metadata of the ability.
     *
     * Public abilities (`public` set to `true`) are also exposed
     * through the default server of the MCP adapter.
     *
     * @return array<string, mixed>
     */
    public function get_mcp_meta(): array;

    /**
     * Execute the ability.
     *
     * @param array<string, mixed> $input Input arguments matching `input_schema`.
     *
     * @return array|WP_Error Payload matching `output_schema`, or an error.
     */
    public function execute( array $input );

    /**
     * Permission check, run before `execute()`.
     *
     * @param array<string, mixed> $input Input arguments.
     *
     * @return bool|WP_Error `true` if allowed, `false` or `WP_Error` otherwise.
     */
    public function has_permission( array $input );

}
