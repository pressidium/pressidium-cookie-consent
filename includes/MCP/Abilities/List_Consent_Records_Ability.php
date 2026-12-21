<?php
/**
 * List consent records ability.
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
 * Return a paginated list of recorded consent decisions.
 *
 * @since 2.0.0
 */
final class List_Consent_Records_Ability extends Abstract_Ability {

    /**
     * @var Consents_Table `Consents_Table` instance.
     */
    private Consents_Table $consents_table;

    /**
     * List_Consent_Records_Ability constructor.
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
        return self::NAMESPACE_PREFIX . '/list-consent-records';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'List consent records', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Return a paginated list of recorded consent decisions (UUID, date, URL, country, anonymized IP, user agent, per-category consent flags).', 'pressidium-cookie-consent' );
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
                'page'     => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'default' => 1,
                ),
                'per_page' => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'maximum' => 100,
                    'default' => 20,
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
            'required'   => array( 'total', 'page', 'per_page', 'records' ),
            'properties' => array(
                'total'    => array( 'type' => 'integer' ),
                'page'     => array( 'type' => 'integer' ),
                'per_page' => array( 'type' => 'integer' ),
                'records'  => array(
                    'type'  => 'array',
                    'items' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id'                  => array( 'type' => 'string' ),
                            'consent_date'        => array( 'type' => 'string' ),
                            'url'                 => array( 'type' => 'string' ),
                            'geo_location'        => array( 'type' => 'string' ),
                            'ip_address'          => array( 'type' => 'string' ),
                            'user_agent'          => array( 'type' => 'string' ),
                            'necessary_consent'   => array( 'type' => 'boolean' ),
                            'analytics_consent'   => array( 'type' => 'boolean' ),
                            'targeting_consent'   => array( 'type' => 'boolean' ),
                            'preferences_consent' => array( 'type' => 'boolean' ),
                            'created_at'          => array( 'type' => 'string' ),
                            'updated_at'          => array( 'type' => 'string' ),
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
     * @return array{total: int, page: int, per_page: int, records: list<array<string, mixed>>}
     *         Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $page     = (int) ( $input['page'] ?? 1 );
        $per_page = (int) ( $input['per_page'] ?? 20 );

        $rows = $this->consents_table->get_rows( $page, $per_page );

        $records = array_map(
            function ( array $row ): array {
                $row['necessary_consent']   = (bool) ( $row['necessary_consent'] ?? false );
                $row['analytics_consent']   = (bool) ( $row['analytics_consent'] ?? false );
                $row['targeting_consent']   = (bool) ( $row['targeting_consent'] ?? false );
                $row['preferences_consent'] = (bool) ( $row['preferences_consent'] ?? false );

                return $row;
            },
            $rows
        );

        return array(
            'total'    => $this->consents_table->get_total_number_of_rows(),
            'page'     => $page,
            'per_page' => $per_page,
            'records'  => $records,
        );
    }

}
