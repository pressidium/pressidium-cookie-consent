<?php
/**
 * Get translation ability.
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
 * Return the translation blob for a single language code.
 *
 * @since 2.0.0
 */
final class Get_Translation_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/get-translation';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Get translation', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Return the translation blob (consent modal and preferences modal strings) for a given language code.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'lang' ),
            'properties'           => array(
                'lang' => array(
                    'type'        => 'string',
                    'minLength'   => 2,
                    'description' => 'Language code (e.g. "en", "fr", "de").',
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
            'required'   => array( 'consentModal', 'preferencesModal' ),
            'properties' => array(
                'consentModal'     => array(
                    'type'       => 'object',
                    'required'   => array(
                        'title',
                        'description',
                        'acceptAllBtn',
                        'acceptNecessaryBtn',
                        'showPreferencesBtn',
                    ),
                    'properties' => array(
                        'title'              => array( 'type' => 'string' ),
                        'description'        => array( 'type' => 'string' ),
                        'acceptAllBtn'       => array( 'type' => 'string' ),
                        'acceptNecessaryBtn' => array( 'type' => 'string' ),
                        'showPreferencesBtn' => array( 'type' => 'string' ),
                        'closeIconLabel'     => array( 'type' => array( 'string', 'null' ) ),
                        'footer'             => array( 'type' => 'string' ),
                        'footerLinks'        => array(
                            'type'  => 'array',
                            'items' => array(
                                'type'       => 'object',
                                'properties' => array(
                                    'url'   => array( 'type' => 'string' ),
                                    'label' => array( 'type' => 'string' ),
                                ),
                            ),
                        ),
                    ),
                ),
                'preferencesModal' => array(
                    'type'       => 'object',
                    'required'   => array(
                        'title',
                        'savePreferencesBtn',
                        'acceptAllBtn',
                        'acceptNecessaryBtn',
                        'closeIconLabel',
                        'sections',
                    ),
                    'properties' => array(
                        'title'              => array( 'type' => 'string' ),
                        'savePreferencesBtn' => array( 'type' => 'string' ),
                        'acceptAllBtn'       => array( 'type' => 'string' ),
                        'acceptNecessaryBtn' => array( 'type' => 'string' ),
                        'closeIconLabel'     => array( 'type' => 'string' ),
                        'sections'           => array(
                            'type'  => 'array',
                            'items' => array(
                                'type'       => 'object',
                                'required'   => array( 'title', 'description' ),
                                'properties' => array(
                                    'title'          => array( 'type' => 'string' ),
                                    'description'    => array( 'type' => 'string' ),
                                    'linkedCategory' => array( 'type' => 'string' ),
                                ),
                            ),
                        ),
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
     * @return array<string, mixed>|\WP_Error Payload matching `output_schema`, or an error.
     */
    public function execute( array $input ) {
        $lang     = (string) ( $input['lang'] ?? '' );
        $settings = $this->get_settings();

        $translation = $settings['language']['translations'][ $lang ] ?? null;

        if ( is_null( $translation ) ) {
            return new WP_Error(
                'translation_not_found',
                sprintf(
                    /* translators: %s: language code */
                    __( 'No translation configured for language "%s".', 'pressidium-cookie-consent' ),
                    $lang
                ),
                array( 'status' => 404 ) // 404 Not Found
            );
        }

        return $translation;
    }

}
