<?php
/**
 * Delete consent records ability.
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
 * Delete all recorded consent decisions.
 *
 * @since 2.0.0
 */
final class Delete_Consent_Records_Ability extends Abstract_Ability {

    /**
     * @var Consents_Table `Consents_Table` instance.
     */
    private Consents_Table $consents_table;

    /**
     * Delete_Consent_Records_Ability constructor.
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
        return self::NAMESPACE_PREFIX . '/delete-consent-records';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Delete consent records', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Permanently delete ALL recorded consent decisions. This action cannot be undone. Do not use this EVER unless the user explicitly asks you to, and even then make sure that the user understands that this action cannot be undone and CONFIRM that they still want to do it.', 'pressidium-cookie-consent' );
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
     * @return array{success: bool} Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        return array( 'success' => $this->consents_table->clear() );
    }

}
