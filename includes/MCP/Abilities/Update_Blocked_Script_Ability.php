<?php
/**
 * Update blocked script ability.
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
 * Patch an existing blocked-script entry located by its src pattern.
 *
 * Only the fields supplied in `patch` are overwritten. To change the src
 * pattern itself, supply the new value as `patch.src`.
 *
 * @since 2.0.0
 */
final class Update_Blocked_Script_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/update-blocked-script';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Update blocked script', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Patch fields of an existing blocked-script entry located by src. Supplied fields in `patch` overwrite existing values.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'src', 'patch' ),
            'properties'           => array(
                'src'   => array( 'type' => 'string' ),
                'patch' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'src'      => array( 'type' => 'string' ),
                        'category' => array(
                            'type' => 'string',
                            'enum' => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
                        ),
                        'isRegex'  => array( 'type' => 'boolean' ),
                    ),
                    'additionalProperties' => false,
                ),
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
        $src   = (string) ( $input['src'] ?? '' );
        $patch = $input['patch'] ?? array();

        $settings        = $this->get_settings();
        $blocked_scripts = $settings['pressidiumOptions']['blockedScripts'] ?? array();

        $new_src = $patch['src'] ?? $src;

        if ( $new_src !== $src ) {
            foreach ( $blocked_scripts as $existing ) {
                if ( isset( $existing['src'] ) && $existing['src'] === $new_src ) {
                    return new WP_Error(
                        'blocked_script_already_exists',
                        sprintf(
                            /* translators: %s: script src */
                            __( 'A blocked-script entry with src "%s" already exists. Use a different src, or update that entry instead.', 'pressidium-cookie-consent' ),
                            $new_src
                        ),
                        array( 'status' => 409 ) // 409 Conflict
                    );
                }
            }
        }

        $found = false;
        foreach ( $blocked_scripts as $index => $existing ) {
            if ( isset( $existing['src'] ) && $existing['src'] === $src ) {
                $blocked_scripts[ $index ] = array_merge( $existing, $patch );
                $found                     = true;
                break;
            }
        }

        if ( ! $found ) {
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

        $settings['pressidiumOptions']['blockedScripts'] = $blocked_scripts;

        return array( 'success' => $this->save_settings( $settings ) );
    }

}
