<?php
/**
 * Remove cookie ability.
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
 * Remove a cookie entry (by name) from a consent category.
 *
 * @since 2.0.0
 */
final class Remove_Cookie_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/remove-cookie';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Remove cookie', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Remove a cookie entry (located by name) from a consent category.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'category', 'name' ),
            'properties'           => array(
                'category' => array(
                    'type' => 'string',
                    'enum' => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
                ),
                'name'     => array( 'type' => 'string' ),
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
        $category = (string) ( $input['category'] ?? '' );
        $name     = (string) ( $input['name'] ?? '' );

        $settings = $this->get_settings();
        $cookies  = $settings['pressidiumOptions']['cookieTable'][ $category ] ?? array();

        $filtered = array_values(
            array_filter(
                $cookies,
                function ( array $cookie ) use ( $name ) {
                    return ( $cookie['name'] ?? null ) !== $name;
                }
            )
        );

        if ( count( $filtered ) === count( $cookies ) ) {
            return new WP_Error(
                'cookie_not_found',
                sprintf(
                    /* translators: 1: cookie name, 2: category */
                    __( 'No cookie named "%1$s" found in category "%2$s".', 'pressidium-cookie-consent' ),
                    $name,
                    $category
                ),
                array( 'status' => 404 ) // 404 Not Found
            );
        }

        $settings['pressidiumOptions']['cookieTable'][ $category ] = $filtered;

        return array( 'success' => $this->save_settings( $settings ) );
    }

}
