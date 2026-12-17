<?php
/**
 * List categories ability.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP\Abilities;

use Pressidium\WP\CookieConsent\MCP\Abstract_Ability;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Return the consent categories block from the settings.
 *
 * @since 2.0.0
 */
final class List_Categories_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/list-categories';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'List categories', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Return the four consent categories (necessary, analytics, targeting, preferences) with their enabled and read-only flags.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'properties'           => new \stdClass(),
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
            'required'   => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
            'properties' => array(
                'necessary'   => array(
                    'type'       => 'object',
                    'required'   => array( 'enabled', 'readOnly' ),
                    'properties' => array(
                        'enabled'  => array( 'type' => 'boolean' ),
                        'readOnly' => array( 'type' => 'boolean' ),
                    ),
                ),
                'analytics'   => array(
                    'type'       => 'object',
                    'required'   => array( 'enabled', 'readOnly' ),
                    'properties' => array(
                        'enabled'  => array( 'type' => 'boolean' ),
                        'readOnly' => array( 'type' => 'boolean' ),
                    ),
                ),
                'targeting'   => array(
                    'type'       => 'object',
                    'required'   => array( 'enabled', 'readOnly' ),
                    'properties' => array(
                        'enabled'  => array( 'type' => 'boolean' ),
                        'readOnly' => array( 'type' => 'boolean' ),
                    ),
                ),
                'preferences' => array(
                    'type'       => 'object',
                    'required'   => array( 'enabled', 'readOnly' ),
                    'properties' => array(
                        'enabled'  => array( 'type' => 'boolean' ),
                        'readOnly' => array( 'type' => 'boolean' ),
                    ),
                ),
            ),
        );
    }

    /**
     * Whether the ability only reads data, without modifying anything.
     *
     * @return bool
     */
    public function is_readonly(): bool {
        return true;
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
     * @return array<string, mixed> Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $settings = $this->get_settings();

        return $settings['categories'] ?? array();
    }

}