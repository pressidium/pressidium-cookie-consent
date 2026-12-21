<?php
/**
 * Add cookie ability.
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
 * Append a cookie declaration to a category's cookie table.
 *
 * If a cookie with the same name already exists in the category, this ability
 * returns an error — use `update-cookie` to modify an existing entry.
 *
 * @since 2.0.0
 */
final class Add_Cookie_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/add-cookie';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Add cookie', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Append a cookie declaration to a consent category. Fails if a cookie with the same name already exists in that category — use `update-cookie` instead.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'category', 'cookie' ),
            'properties'           => array(
                'category' => array(
                    'type' => 'string',
                    'enum' => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
                ),
                'cookie'   => array(
                    'type'                 => 'object',
                    'required'             => array( 'name', 'domain', 'expiration', 'path', 'description', 'isRegex' ),
                    'properties'           => array(
                        'name'        => array( 'type' => 'string' ),
                        'domain'      => array( 'type' => 'string' ),
                        'expiration'  => array( 'type' => 'string' ),
                        'path'        => array( 'type' => 'string' ),
                        'description' => array( 'type' => 'string' ),
                        'isRegex'     => array( 'type' => 'boolean' ),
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
        return false;
    }

    /**
     * Execute the ability.
     *
     * @param array<string, mixed> $input Input arguments matching `input_schema`.
     *
     * @return array{success: bool}|\WP_Error Payload matching `output_schema`, or an error.
     */
    public function execute( array $input ) {
        $category = (string) ( $input['category'] ?? '' );
        $cookie   = $input['cookie'] ?? array();

        $settings = $this->get_settings();
        $cookies  = $settings['pressidiumOptions']['cookieTable'][ $category ] ?? array();

        foreach ( $cookies as $existing ) {
            if ( isset( $existing['name'] ) && $existing['name'] === $cookie['name'] ) {
                return new WP_Error(
                    'cookie_already_exists',
                    sprintf(
                        /* translators: 1: cookie name, 2: category */
                        __( 'A cookie named "%1$s" already exists in category "%2$s". Use `update-cookie` to modify it.', 'pressidium-cookie-consent' ),
                        $cookie['name'],
                        $category
                    ),
                    array( 'status' => 409 ) // 409 Conflict
                );
            }
        }

        $cookies[] = $cookie;

        $settings['pressidiumOptions']['cookieTable'][ $category ] = $cookies;

        return array( 'success' => $this->save_settings( $settings ) );
    }

}
