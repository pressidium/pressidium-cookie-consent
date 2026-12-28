<?php
/**
 * Update Google Consent Mode ability.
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
 * Update Google Consent Mode v2 configuration (`pressidiumOptions.gcm`).
 *
 * @since 2.0.0
 */
final class Update_Gcm_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/update-gcm';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Update Google Consent Mode', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Update Google Consent Mode v2: enable/disable, implementation strategy, ad data redaction, URL passthrough, and per-region defaults.', 'pressidium-cookie-consent' );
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
                'enabled'          => array( 'type' => 'boolean' ),
                'implementation'   => array(
                    'type'        => 'string',
                    'enum'        => array( 'gtag', 'gtm' ),
                    'description' => 'Either "gtag" (Google tag) or "gtm" (Google Tag Manager). Ads data redaction, URL passthrough, and regions only apply to "gtag".',
                ),
                'adsDataRedaction' => array( 'type' => 'boolean' ),
                'urlPassthrough'   => array( 'type' => 'boolean' ),
                'regions'          => array(
                    'type'        => 'array',
                    'description' => 'Regions to add or update. A region matching the country and subdivisions of an existing one updates its default consent states, any other region is added. Regions not listed here are kept as they are.',
                    'items'       => array(
                        'type'                 => 'object',
                        'required'             => array( 'country', 'default_consent_states' ),
                        'properties'           => array(
                            'country'                => array(
                                'type'        => 'string',
                                'pattern'     => '^[a-zA-Z]{2}$',
                                'description' => 'ISO 3166-1 alpha-2 country code (e.g. "us").',
                            ),
                            'subdivisions'           => array(
                                'type'        => 'array',
                                'description' => 'ISO 3166-2 subdivision codes of the country (e.g. "us-ca"). Leave empty to apply to the whole country.',
                                'items'       => array(
                                    'type'    => 'string',
                                    'pattern' => '^[a-zA-Z]{2}-[a-zA-Z0-9]{1,3}$',
                                ),
                            ),
                            'default_consent_states' => array(
                                'type'                 => 'object',
                                'description'          => 'Default consent states of the region. States not given are kept for existing regions, and denied for new ones.',
                                'properties'           => array(
                                    'ad_storage'              => array( 'type' => 'boolean' ),
                                    'ad_user_data'            => array( 'type' => 'boolean' ),
                                    'ad_personalization'      => array( 'type' => 'boolean' ),
                                    'analytics_storage'       => array( 'type' => 'boolean' ),
                                    'functionality_storage'   => array( 'type' => 'boolean' ),
                                    'personalization_storage' => array( 'type' => 'boolean' ),
                                    'security_storage'        => array( 'type' => 'boolean' ),
                                ),
                                'additionalProperties' => false,
                            ),
                        ),
                        'additionalProperties' => false,
                    ),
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
     * Return the key identifying the given region.
     *
     * Regions with the same country and subdivisions (in any order) share the same key.
     *
     * @param array<string, mixed> $region Region to get the key of.
     *
     * @return string
     */
    private function get_region_key( array $region ): string {
        $subdivisions = array_map( 'strtolower', $region['subdivisions'] ?? array() );
        sort( $subdivisions );

        return strtolower( $region['country'] ?? '' ) . '|' . implode( ',', $subdivisions );
    }

    /**
     * Merge the given regions into the existing ones.
     *
     * A region matching an existing one updates its default consent states,
     * any other region is appended, and existing regions not given are kept.
     *
     * @param array<int, array<string, mixed>> $regions     Existing regions.
     * @param array<int, array<string, mixed>> $new_regions Regions to merge.
     *
     * @return array<int, array<string, mixed>>
     */
    private function merge_regions( array $regions, array $new_regions ): array {
        foreach ( $new_regions as $new_region ) {
            // Codes are stored in lowercase, like the admin UI does
            $new_region['country']      = strtolower( $new_region['country'] );
            $new_region['subdivisions'] = array_map( 'strtolower', $new_region['subdivisions'] ?? array() );

            $new_region_key = $this->get_region_key( $new_region );

            foreach ( $regions as $index => $region ) {
                if ( $this->get_region_key( $region ) === $new_region_key ) {
                    $regions[ $index ]['default_consent_states'] = array_merge(
                        $region['default_consent_states'] ?? array(),
                        $new_region['default_consent_states']
                    );

                    continue 2;
                }
            }

            // New region, deny any consent states not given (like the admin UI does)
            $new_region['default_consent_states'] = array_merge(
                array(
                    'ad_storage'              => false,
                    'ad_user_data'            => false,
                    'ad_personalization'      => false,
                    'analytics_storage'       => false,
                    'functionality_storage'   => false,
                    'personalization_storage' => false,
                    'security_storage'        => false,
                ),
                $new_region['default_consent_states']
            );

            $regions[] = $new_region;
        }

        return $regions;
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
        $gcm      = $settings['pressidiumOptions']['gcm'] ?? array();

        if ( isset( $input['regions'] ) ) {
            $gcm['regions'] = $this->merge_regions( $gcm['regions'] ?? array(), $input['regions'] );

            unset( $input['regions'] );
        }

        $settings['pressidiumOptions']['gcm'] = array_merge( $gcm, $input );

        return array( 'success' => $this->save_settings( $settings ) );
    }

}