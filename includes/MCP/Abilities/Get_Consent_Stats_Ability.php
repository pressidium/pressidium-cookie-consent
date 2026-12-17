<?php
/**
 * Get consent stats ability.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP\Abilities;

use Pressidium\WP\CookieConsent\Database\Tables\Consents_Table;
use Pressidium\WP\CookieConsent\Logging\Logger;
use Pressidium\WP\CookieConsent\MCP\Abstract_Ability;
use Pressidium\WP\CookieConsent\Settings;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Return aggregate consent statistics.
 *
 * @since 2.0.0
 */
final class Get_Consent_Stats_Ability extends Abstract_Ability {

    /**
     * @var Consents_Table `Consents_Table` instance.
     */
    private Consents_Table $consents_table;

    /**
     * Get_Consent_Stats_Ability constructor.
     *
     * @param Settings       $settings
     * @param Logger         $logger
     * @param Consents_Table $consents_table
     */
    public function __construct( Settings $settings, Logger $logger, Consents_Table $consents_table ) {
        parent::__construct( $settings, $logger );

        $this->consents_table = $consents_table;
    }

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/get-consent-stats';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Get consent stats', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Return aggregate consent statistics: total recorded decisions plus per-category acceptance counts.', 'pressidium-cookie-consent' );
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
            'required'   => array( 'total', 'accepted' ),
            'properties' => array(
                'total'    => array( 'type' => 'integer' ),
                'accepted' => array(
                    'type'       => 'object',
                    'required'   => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
                    'properties' => array(
                        'necessary'   => array( 'type' => 'integer' ),
                        'analytics'   => array( 'type' => 'integer' ),
                        'targeting'   => array( 'type' => 'integer' ),
                        'preferences' => array( 'type' => 'integer' ),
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
     * @return array{total: int, accepted: array<string, int>} Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $rows = $this->consents_table->get_all_rows();

        $accepted = array(
            'necessary'   => 0,
            'analytics'   => 0,
            'targeting'   => 0,
            'preferences' => 0,
        );

        foreach ( $rows as $row ) {
            if ( ! empty( $row['necessary_consent'] ) ) {
                $accepted['necessary'] += 1;
            }
            if ( ! empty( $row['analytics_consent'] ) ) {
                $accepted['analytics'] += 1;
            }
            if ( ! empty( $row['targeting_consent'] ) ) {
                $accepted['targeting'] += 1;
            }
            if ( ! empty( $row['preferences_consent'] ) ) {
                $accepted['preferences'] += 1;
            }
        }

        return array(
            'total'    => count( $rows ),
            'accepted' => $accepted,
        );
    }

}
