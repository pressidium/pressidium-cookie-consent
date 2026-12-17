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
 * `Abilities_Manager` wires `execute_callback` and `permission_callback`
 * to the methods declared here, so concrete classes never need to call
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
     * Ability arguments to pass to `wp_register_ability()`.
     *
     * Must include:
     *
     * - `label`
     * - `description`
     * - `category`
     * - `input_schema`
     * - `output_schema`
     * - `meta`
     *
     * The `execute_callback` and `permission_callback` keys
     * are wired in by `Abilities_Manager`.
     *
     * @return array<string, mixed>
     */
    public function get_args(): array;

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
