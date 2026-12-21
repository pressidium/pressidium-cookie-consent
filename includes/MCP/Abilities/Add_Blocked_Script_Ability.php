<?php
/**
 * Add blocked script ability.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP\Abilities;

use Pressidium\WP\CookieConsent\MCP\Abstract_Ability;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Append a blocked-script entry.
 *
 * If an entry with the same `src` already exists, this ability returns an error.
 * Use `update-blocked-script` to modify an existing entry.
 *
 * @since 2.0.0
 */
final class Add_Blocked_Script_Ability extends Abstract_Ability {

    /**
     * Ability ID.
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/add-blocked-script';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Add blocked script', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Append a blocked-script entry (src pattern, consent category, isRegex). Fails if an entry with the same src already exists — use `update-blocked-script` instead.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'src', 'category', 'isRegex' ),
            'properties'           => array(
                'src'      => array( 'type' => 'string' ),
                'category' => array(
                    'type' => 'string',
                    'enum' => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
                ),
                'isRegex'  => array( 'type' => 'boolean' ),
            ),
            'additionalProperties' => false,
        );
    }

    /**
     * Return the JSON schema of the payload `execute()` returns.
     *
     * @return array<string, mixed>
     */
    public function get_output_schema(): array {
        return array(
            'type'       => 'object',
            'required'   => array( 'success' ),
            'properties' => array(
                'success' => array( 'type' => 'boolean' ),
            ),
        );
    }

    /**
     * Whether the ability only reads data, without modifying anything.
     *
     * @return bool
     */
    public function is_readonly(): bool {
        return false;
    }

    /**
     * Whether the ability may perform destructive updates (e.g. delete data).
     *
     * Only meaningful for abilities that are not read-only.
     *
     * @return bool
     */
    public function is_destructive(): bool {
        return false;
    }

    /**
     * Whether calling the ability repeatedly with the same input has no additional effect.
     *
     * @return bool
     */
    public function is_idempotent(): bool {
        return false;
    }

    /**
     * Execute the ability.
     *
     * @param array<string, mixed> $input Input arguments matching `input_schema`.
     *
     * @return array{success: bool}|WP_Error Payload matching `output_schema`, or an error.
     */
    public function execute( array $input ) {
        $src      = (string) ( $input['src'] ?? '' );
        $category = (string) ( $input['category'] ?? '' );
        $is_regex = (bool) ( $input['isRegex'] ?? false );

        $settings        = $this->get_settings();
        $blocked_scripts = $settings['pressidiumOptions']['blockedScripts'] ?? array();

        foreach ( $blocked_scripts as $existing ) {
            if ( isset( $existing['src'] ) && $existing['src'] === $src ) {
                return new WP_Error(
                    'blocked_script_already_exists',
                    sprintf(
                        /* translators: %s: script src */
                        __( 'A blocked-script entry with src "%s" already exists. Use `update-blocked-script` to modify it.', 'pressidium-cookie-consent' ),
                        $src
                    ),
                    array( 'status' => 409 ) // 409 Conflict
                );
            }
        }

        $blocked_scripts[] = array(
            'src'      => $src,
            'category' => $category,
            'isRegex'  => $is_regex,
        );

        $settings['pressidiumOptions']['blockedScripts'] = $blocked_scripts;

        return array( 'success' => $this->save_settings( $settings ) );
    }

}
