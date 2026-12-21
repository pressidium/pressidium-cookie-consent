<?php
/**
 * Update banner behavior ability.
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
 * Update top-level banner behavior flags and the consent cookie definition.
 *
 * All input fields are optional. Only supplied keys are merged into the settings blob.
 *
 * @since 2.0.0
 */
final class Update_Banner_Behavior_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/update-banner-behavior';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Update banner behavior', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Update top-level banner behavior flags (autoShow, autoClearCookies, manageScriptTags, hideFromBots, reconsent, disablePageInteraction) and/or the consent cookie definition.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'properties'           => array(
                'autoShow'               => array( 'type' => 'boolean' ),
                'disablePageInteraction' => array( 'type' => 'boolean' ),
                'autoClearCookies'       => array( 'type' => 'boolean' ),
                'manageScriptTags'       => array( 'type' => 'boolean' ),
                'hideFromBots'           => array( 'type' => 'boolean' ),
                'reconsent'              => array( 'type' => 'boolean' ),
                'cookie'                 => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'expiresAfterDays' => array(
                            'type'    => 'integer',
                            'minimum' => 1,
                        ),
                        'path'             => array( 'type' => 'string' ),
                        'domain'           => array( 'type' => 'string' ),
                        'name'             => array( 'type' => 'string' ),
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
     * @return array{success: bool} Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $settings = $this->get_settings();

        foreach ( array( 'autoShow', 'disablePageInteraction', 'autoClearCookies', 'manageScriptTags', 'hideFromBots', 'reconsent' ) as $key ) {
            if ( array_key_exists( $key, $input ) ) {
                $settings[ $key ] = (bool) $input[ $key ];
            }
        }

        if ( isset( $input['cookie'] ) && is_array( $input['cookie'] ) ) {
            $settings['cookie'] = array_merge( $settings['cookie'] ?? array(), $input['cookie'] );
        }

        return array( 'success' => $this->save_settings( $settings ) );
    }

}
