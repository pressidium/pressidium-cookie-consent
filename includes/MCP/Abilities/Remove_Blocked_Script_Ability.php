<?php
/**
 * Remove blocked script ability.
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
 * Remove a blocked-script entry by its src pattern.
 *
 * @since 2.0.0
 */
final class Remove_Blocked_Script_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/remove-blocked-script';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Remove blocked script', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Remove a blocked-script entry located by its src pattern.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'src' ),
            'properties'           => array(
                'src' => array( 'type' => 'string' ),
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
        return true;
    }

    /**
     * Whether calling the ability repeatedly with the same input has no additional effect.
     *
     * @return bool
     */
    public function is_idempotent(): bool {
        return true;
    }

    /**
     * Execute the ability.
     *
     * @param array<string, mixed> $input Input arguments matching `input_schema`.
     *
     * @return array{success: bool}|WP_Error Payload matching `output_schema`, or an error.
     */
    public function execute( array $input ) {
        $src = (string) ( $input['src'] ?? '' );

        $settings        = $this->get_settings();
        $blocked_scripts = $settings['pressidiumOptions']['blockedScripts'] ?? array();

        $filtered = array_values(
            array_filter(
                $blocked_scripts,
                function ( array $entry ) use ( $src ) {
                    return ( $entry['src'] ?? null ) !== $src;
                }
            )
        );

        if ( count( $filtered ) === count( $blocked_scripts ) ) {
            return new WP_Error(
                'blocked_script_not_found',
                sprintf(
                    /* translators: %s: script src */
                    __( 'No blocked-script entry with src "%s" found.', 'pressidium-cookie-consent' ),
                    $src
                ),
                array( 'status' => 404 ) // 404 Not Found
            );
        }

        $settings['pressidiumOptions']['blockedScripts'] = $filtered;

        return array( 'success' => $this->save_settings( $settings ) );
    }

}
