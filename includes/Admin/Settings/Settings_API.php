<?php
/**
 * Settings API.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2023 Pressidium
 */

namespace Pressidium\WP\CookieConsent\Admin\Settings;

use Pressidium\WP\CookieConsent\Database\Exporter;
use Pressidium\WP\CookieConsent\Hooks\Actions;
use Pressidium\WP\CookieConsent\Logging\Logger;
use Pressidium\WP\CookieConsent\Settings;
use Pressidium\WP\CookieConsent\Migrator;
use Pressidium\WP\CookieConsent\Emoji;
use Pressidium\WP\CookieConsent\Logs;
use Pressidium\WP\CookieConsent\Geo_Locator;
use Pressidium\WP\CookieConsent\Database\Tables\Consents_Table;
use Pressidium\WP\CookieConsent\Utils\Date_Utils;
use Pressidium\WP\CookieConsent\Rate_Limiting\Rate_Limiter;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

use Exception;

use const Pressidium\WP\CookieConsent\VERSION;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Settings_API class.
 *
 * @since 1.0.0
 */
class Settings_API implements Actions {

    /**
     * @var string REST route namespace.
     */
    const REST_NAMESPACE = 'pressidium-cookie-consent/v1';

    /**
     * @var string Pattern matching language codes used as translation keys (e.g. `en`, `pt-BR`).
     */
    const LANGUAGE_CODE_PATTERN = '^[a-zA-Z]{2,3}(-[a-zA-Z0-9]+)*$';

    /**
     * @var Settings Instance of `Settings`.
     */
    private Settings $settings;

    /**
     * @var Logger Instance of `Logger`.
     */
    private Logger $logger;

    /**
     * @var Logs Instance of `Logs`.
     */
    private Logs $logs;

    /**
     * @var Geo_Locator Instance of `Geo_Locator`.
     */
    private Geo_Locator $geo_locator;

    /**
     * @var Consents_Table Instance of `Consents_Table`.
     */
    private Consents_Table $consents_table;

    /**
     * @var Exporter Instance of `Exporter`.
     */
    private Exporter $exporter;

    /**
     * @var Rate_Limiter Instance of `Rate_Limiter`.
     */
    private Rate_Limiter $rate_limiter;

    /**
     * Settings_API constructor.
     *
     * @param Settings     $settings
     * @param Logger       $logger
     * @param Logs         $logs
     * @param Geo_Locator  $geo_locator
     * @param Exporter     $exporter
     * @param Rate_Limiter $rate_limiter
     */
    public function __construct(
        Settings $settings,
        Logger $logger,
        Logs $logs,
        Geo_Locator $geo_locator,
        Consents_Table $consents_table,
        Exporter $exporter,
        Rate_Limiter $rate_limiter
    ) {
        $this->settings       = $settings;
        $this->logger         = $logger;
        $this->logs           = $logs;
        $this->geo_locator    = $geo_locator;
        $this->consents_table = $consents_table;
        $this->exporter       = $exporter;
        $this->rate_limiter   = $rate_limiter;
    }

    /**
     * Return the settings schema to sanitize the request.
     *
     * @link https://developer.wordpress.org/reference/functions/rest_sanitize_value_from_schema/
     *
     * @return array
     */
    private function get_settings_schema(): array {
        return array(
            'type' => 'object',
            'required' => array(
                'autoShow',
                'disablePageInteraction',
                'autoClearCookies',
                'manageScriptTags',
                'hideFromBots',
                'reconsent',
                'cookie',
                'categories',
                'language',
                'guiOptions',
                'pressidiumOptions',
            ),
            'properties' => array(
                'autoShow' => array(
                    'type' => 'boolean',
                ),
                'disablePageInteraction' => array(
                    'type' => 'boolean',
                ),
                'autoClearCookies' => array(
                    'type' => 'boolean',
                ),
                'manageScriptTags' => array(
                    'type' => 'boolean',
                ),
                'hideFromBots' => array(
                    'type' => 'boolean',
                ),
                'reconsent' => array(
                    'type' => 'boolean',
                ),
                'cookie' => array(
                    'type' => 'object',
                    'required' => array(
                        'expiresAfterDays',
                        'path',
                        'domain',
                        'name',
                    ),
                    'properties' => array(
                        'expiresAfterDays' => array(
                            'type' => 'integer',
                        ),
                        'path' => array(
                            'type' => 'string',
                        ),
                        'domain' => array(
                            'type' => 'string',
                        ),
                        'name' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
                'categories' => array(
                    'type' => 'object',
                    'required' => array(
                        'necessary',
                        'analytics',
                        'targeting',
                        'preferences',
                    ),
                    'properties' => array(
                        'necessary' => array(
                            'type' => 'object',
                            'required' => array(
                                'enabled',
                                'readOnly',
                            ),
                            'properties' => array(
                                'enabled' => array(
                                    'type' => 'boolean',
                                ),
                                'readOnly' => array(
                                    'type' => 'boolean',
                                ),
                            ),
                        ),
                        'analytics' => array(
                            'type' => 'object',
                            'required' => array(
                                'enabled',
                                'readOnly',
                            ),
                            'properties' => array(
                                'enabled' => array(
                                    'type' => 'boolean',
                                ),
                                'readOnly' => array(
                                    'type' => 'boolean',
                                ),
                            ),
                        ),
                        'targeting' => array(
                            'type' => 'object',
                            'required' => array(
                                'enabled',
                                'readOnly',
                            ),
                            'properties' => array(
                                'enabled' => array(
                                    'type' => 'boolean',
                                ),
                                'readOnly' => array(
                                    'type' => 'boolean',
                                ),
                            ),
                        ),
                        'preferences' => array(
                            'type' => 'object',
                            'required' => array(
                                'enabled',
                                'readOnly',
                            ),
                            'properties' => array(
                                'enabled' => array(
                                    'type' => 'boolean',
                                ),
                                'readOnly' => array(
                                    'type' => 'boolean',
                                ),
                            ),
                        ),
                    ),
                ),
                'language' => array(
                    'type' => 'object',
                    'required' => array(
                        'default',
                        'autoDetect',
                        'translations',
                    ),
                    'properties' => array(
                        'default' => array(
                            'type' => 'string',
                        ),
                        'autoDetect' => array(
                            'type' => 'string',
                        ),
                        'translations' => array(
                            'type' => 'object',
                            'patternProperties' => array(
                                self::LANGUAGE_CODE_PATTERN => array(
                                    'type' => 'object',
                                    'required' => array(
                                        'consentModal',
                                        'preferencesModal',
                                    ),
                                    'properties' => array(
                                        'consentModal' => array(
                                            'type' => 'object',
                                            'required' => array(
                                                'title',
                                                'description',
                                                'acceptAllBtn',
                                                'acceptNecessaryBtn',
                                                'showPreferencesBtn',
                                            ),
                                            'properties' => array(
                                                'title' => array(
                                                    'type' => 'string',
                                                ),
                                                'description' => array(
                                                    'type' => 'string',
                                                ),
                                                'acceptAllBtn' => array(
                                                    'type' => 'string',
                                                ),
                                                'acceptNecessaryBtn' => array(
                                                    'type' => 'string',
                                                ),
                                                'showPreferencesBtn' => array(
                                                    'type' => 'string',
                                                ),
                                                'closeIconLabel' => array(
                                                    'type' => array( 'string', 'null' ),
                                                ),
                                                'footer' => array(
                                                    'type' => 'string',
                                                ),
                                                'footerLinks' => array(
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
                                            'type' => 'object',
                                            'required' => array(
                                                'title',
                                                'savePreferencesBtn',
                                                'acceptAllBtn',
                                                'acceptNecessaryBtn',
                                                'closeIconLabel',
                                                'sections',
                                            ),
                                            'properties' => array(
                                                'title' => array(
                                                    'type' => 'string',
                                                ),
                                                'savePreferencesBtn' => array(
                                                    'type' => 'string',
                                                ),
                                                'acceptAllBtn' => array(
                                                    'type' => 'string',
                                                ),
                                                'acceptNecessaryBtn' => array(
                                                    'type' => 'string',
                                                ),
                                                'closeIconLabel' => array(
                                                    'type' => 'string',
                                                ),
                                                'sections' => array(
                                                    'type' => 'array',
                                                    'items' => array(
                                                        'type' => 'object',
                                                        'required' => array(
                                                            'title',
                                                            'description',
                                                        ),
                                                        'properties' => array(
                                                            'title' => array(
                                                                'type' => 'string',
                                                            ),
                                                            'description' => array(
                                                                'type' => 'string',
                                                            ),
                                                            'linkedCategory' => array(
                                                                'type' => 'string',
                                                            ),
                                                        ),
                                                    ),
                                                ),
                                            ),
                                        ),
                                    ),
                                ),
                            ),
                        ),
                    ),
                ),
                'guiOptions' => array(
                    'type' => 'object',
                    'required' => array(
                        'consentModal',
                        'preferencesModal',
                    ),
                    'properties' => array(
                        'consentModal' => array(
                            'type' => 'object',
                            'required' => array(
                                'layout',
                                'position',
                                'equalWeightButtons',
                                'flipButtons',
                            ),
                            'properties' => array(
                                'layout' => array(
                                    'type' => 'string',
                                ),
                                'position' => array(
                                    'type' => 'string',
                                ),
                                'transition' => array(
                                    'type' => 'string',
                                ),
                                'equalWeightButtons' => array(
                                    'type' => 'boolean',
                                ),
                                'flipButtons' => array(
                                    'type' => 'boolean',
                                ),
                            ),
                        ),
                        'preferencesModal' => array(
                            'type' => 'object',
                            'required' => array(
                                'layout',
                                'position',
                                'equalWeightButtons',
                                'flipButtons',
                            ),
                            'properties' => array(
                                'layout' => array(
                                    'type' => 'string',
                                ),
                                'position' => array(
                                    'type' => 'string',
                                ),
                                'equalWeightButtons' => array(
                                    'type' => 'boolean',
                                ),
                                'flipButtons' => array(
                                    'type' => 'boolean',
                                ),
                            ),
                        ),
                    ),
                ),
                'pressidiumOptions' => array(
                    'type' => 'object',
                    'required' => array(
                        'cookieTable',
                        'cookieTableHeaders',
                        'blockedScripts',
                        'font',
                        'floatingButton',
                        'colors',
                        'gcm',
                    ),
                    'properties' => array(
                        'cookieTable' => array(
                            'type' => 'object',
                            'required' => array(
                                'necessary',
                                'analytics',
                                'targeting',
                                'preferences',
                            ),
                            'properties' => array(
                                'necessary' => array(
                                    'type' => 'array',
                                    'items' => array(
                                        'type' => 'object',
                                        'required' => array(
                                            'name',
                                            'domain',
                                            'expiration',
                                            'path',
                                            'description',
                                            'isRegex',
                                        ),
                                        'properties' => array(
                                            'name' => array(
                                                'type' => 'string',
                                            ),
                                            'domain' => array(
                                                'type' => 'string',
                                            ),
                                            'expiration' => array(
                                                'type' => 'string',
                                            ),
                                            'path' => array(
                                                'type' => 'string',
                                            ),
                                            'description' => array(
                                                'type' => 'string',
                                            ),
                                            'isRegex' => array(
                                                'type' => 'boolean',
                                            ),
                                        ),
                                    ),
                                ),
                                'analytics' => array(
                                    'type' => 'array',
                                    'items' => array(
                                        'type' => 'object',
                                        'required' => array(
                                            'name',
                                            'domain',
                                            'expiration',
                                            'path',
                                            'description',
                                            'isRegex',
                                        ),
                                        'properties' => array(
                                            'name' => array(
                                                'type' => 'string',
                                            ),
                                            'domain' => array(
                                                'type' => 'string',
                                            ),
                                            'expiration' => array(
                                                'type' => 'string',
                                            ),
                                            'path' => array(
                                                'type' => 'string',
                                            ),
                                            'description' => array(
                                                'type' => 'string',
                                            ),
                                            'isRegex' => array(
                                                'type' => 'boolean',
                                            ),
                                        ),
                                    ),
                                ),
                                'targeting' => array(
                                    'type' => 'array',
                                    'items' => array(
                                        'type' => 'object',
                                        'required' => array(
                                            'name',
                                            'domain',
                                            'expiration',
                                            'path',
                                            'description',
                                            'isRegex',
                                        ),
                                        'properties' => array(
                                            'name' => array(
                                                'type' => 'string',
                                            ),
                                            'domain' => array(
                                                'type' => 'string',
                                            ),
                                            'expiration' => array(
                                                'type' => 'string',
                                            ),
                                            'path' => array(
                                                'type' => 'string',
                                            ),
                                            'description' => array(
                                                'type' => 'string',
                                            ),
                                            'isRegex' => array(
                                                'type' => 'boolean',
                                            ),
                                        ),
                                    ),
                                ),
                                'preferences' => array(
                                    'type' => 'array',
                                    'items' => array(
                                        'type' => 'object',
                                        'required' => array(
                                            'name',
                                            'domain',
                                            'expiration',
                                            'path',
                                            'description',
                                            'isRegex',
                                        ),
                                        'properties' => array(
                                            'name' => array(
                                                'type' => 'string',
                                            ),
                                            'domain' => array(
                                                'type' => 'string',
                                            ),
                                            'expiration' => array(
                                                'type' => 'string',
                                            ),
                                            'path' => array(
                                                'type' => 'string',
                                            ),
                                            'description' => array(
                                                'type' => 'string',
                                            ),
                                            'isRegex' => array(
                                                'type' => 'boolean',
                                            ),
                                        ),
                                    ),
                                ),
                            ),
                        ),
                        'cookieTableHeaders' => array(
                            'type' => 'object',
                            'required' => array(
                                'translations',
                            ),
                            'properties' => array(
                                'translations' => array(
                                    'type' => 'object',
                                    'patternProperties' => array(
                                        self::LANGUAGE_CODE_PATTERN => array(
                                            'type' => 'object',
                                            'required' => array(
                                                'name',
                                                'domain',
                                                'expiration',
                                                'path',
                                                'description',
                                            ),
                                            'properties' => array(
                                                'name' => array(
                                                    'type' => 'string',
                                                ),
                                                'domain' => array(
                                                    'type' => 'string',
                                                ),
                                                'expiration' => array(
                                                    'type' => 'string',
                                                ),
                                                'path' => array(
                                                    'type' => 'string',
                                                ),
                                                'description' => array(
                                                    'type' => 'string',
                                                ),
                                            ),
                                        ),
                                    ),
                                ),
                            ),
                        ),
                        'blockedScripts' => array(
                            'type' => 'array',
                            'items' => array(
                                'type' => 'object',
                                'required' => array(
                                    'src',
                                    'category',
                                    'isRegex',
                                ),
                                'properties' => array(
                                    'src' => array(
                                        'type' => 'string',
                                    ),
                                    'category' => array(
                                        'type' => 'string',
                                    ),
                                    'isRegex' => array(
                                        'type' => 'boolean',
                                    ),
                                ),
                            ),
                        ),
                        'font' => array(
                            'type' => 'object',
                            'required' => array(
                                'name',
                                'slug',
                                'family',
                            ),
                        ),
                        'floatingButton' => array(
                            'type' => 'object',
                            'required' => array(
                                'enabled',
                                'size',
                                'position',
                                'icon',
                                'transition',
                            ),
                        ),
                        'colors' => array(
                            'type' => 'object',
                            'required' => array(
                                'bg',
                                'primary-color',
                                'btn-primary-bg',
                                'btn-primary-color',
                                'btn-primary-hover-bg',
                                'btn-primary-hover-color',
                                'btn-secondary-bg',
                                'btn-secondary-color',
                                'btn-secondary-hover-bg',
                                'btn-secondary-hover-color',
                                'toggle-off-bg',
                                'toggle-on-knob-bg',
                                'toggle-readonly-bg',
                                'toggle-knob-bg',
                                'toggle-knob-icon-color',
                                'cookie-category-block-bg',
                                'cookie-category-block-hover-bg',
                                'separator-border-color',
                                'block-text',
                                'cookie-table-border',
                                'overlay-bg',
                                'webkit-scrollbar-bg',
                                'webkit-scrollbar-bg-hover',
                                'btn-floating-bg',
                                'btn-floating-icon',
                                'btn-floating-hover-bg',
                                'btn-floating-hover-icon',
                            ),
                            'properties' => array(
                                'bg' => array(
                                    'type' => 'string',
                                ),
                                'primary-color' => array(
                                    'type' => 'string',
                                ),
                                'btn-primary-bg' => array(
                                    'type' => 'string',
                                ),
                                'btn-primary-color' => array(
                                    'type' => 'string',
                                ),
                                'btn-primary-hover-bg' => array(
                                    'type' => 'string',
                                ),
                                'btn-primary-hover-color' => array(
                                    'type' => 'string',
                                ),
                                'btn-secondary-bg' => array(
                                    'type' => 'string',
                                ),
                                'btn-secondary-color' => array(
                                    'type' => 'string',
                                ),
                                'btn-secondary-hover-bg' => array(
                                    'type' => 'string',
                                ),
                                'btn-secondary-hover-color' => array(
                                    'type' => 'string',
                                ),
                                'toggle-off-bg' => array(
                                    'type' => 'string',
                                ),
                                'toggle-on-knob-bg' => array(
                                    'type' => 'string',
                                ),
                                'toggle-readonly-bg' => array(
                                    'type' => 'string',
                                ),
                                'toggle-knob-bg' => array(
                                    'type' => 'string',
                                ),
                                'toggle-knob-icon-color' => array(
                                    'type' => 'string',
                                ),
                                'cookie-category-block-bg' => array(
                                    'type' => 'string',
                                ),
                                'cookie-category-block-hover-bg' => array(
                                    'type' => 'string',
                                ),
                                'separator-border-color' => array(
                                    'type' => 'string',
                                ),
                                'block-text' => array(
                                    'type' => 'string',
                                ),
                                'cookie-table-border' => array(
                                    'type' => 'string',
                                ),
                                'overlay-bg' => array(
                                    'type' => 'string',
                                ),
                                'webkit-scrollbar-bg' => array(
                                    'type' => 'string',
                                ),
                                'webkit-scrollbar-bg-hover' => array(
                                    'type' => 'string',
                                ),
                                'btn-floating-bg' => array(
                                    'type' => 'string',
                                ),
                                'btn-floating-icon' => array(
                                    'type' => 'string',
                                ),
                                'btn-floating-hover-bg' => array(
                                    'type' => 'string',
                                ),
                                'btn-floating-hover-icon' => array(
                                    'type' => 'string',
                                ),
                            ),
                        ),
                        'consentModalCloseIcon' => array(
                            'type' => 'boolean',
                        ),
                        'showConsentModalFooter' => array(
                            'type' => 'boolean',
                        ),
                        'recordConsents' => array(
                            'type' => 'boolean',
                        ),
                        'hideEmptyCategories' => array(
                            'type' => 'boolean',
                        ),
                        'gcm' => array(
                            'type' => 'object',
                            'required' => array(
                                'enabled',
                                'implementation',
                                'adsDataRedaction',
                                'urlPassthrough',
                                'regions',
                            ),
                            'properties' => array(
                                'enabled' => array(
                                    'type' => 'boolean',
                                ),
                                'implementation' => array(
                                    'type' => 'string',
                                ),
                                'adsDataRedaction' => array(
                                    'type' => 'boolean',
                                ),
                                'urlPassthrough' => array(
                                    'type' => 'boolean',
                                ),
                                'regions' => array(
                                    'type'  => 'array',
                                    'items' => array(
                                        'type' => 'object',
                                        'required' => array(
                                            'country',
                                            'default_consent_states',
                                        ),
                                        'properties' => array(
                                            'country' => array(
                                                'type' => 'string',
                                            ),
                                            'subdivisions' => array(
                                                'type'  => 'array',
                                                'items' => array( 'type' => 'string' ),
                                            ),
                                            'default_consent_states' => array(
                                                'type' => 'object',
                                                'properties' => array(
                                                    'ad_storage' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                    'ad_user_data' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                    'ad_personalization' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                    'analytics_storage' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                    'functionality_storage' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                    'personalization_storage' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                    'security_storage' => array(
                                                        'type' => 'boolean'
                                                    ),
                                                ),
                                            ),
                                        ),
                                    ),
                                ),
                            ),
                        ),
                        'googleTagGateway' => array(
                            'type' => 'object',
                            'required' => array(
                                'proxyEnabled',
                                'gtagId',
                            ),
                            'properties' => array(
                                'proxyEnabled' => array(
                                    'type' => 'boolean',
                                ),
                                'gtagId' => array(
                                    'type' => 'string',
                                ),
                            ),
                        ),
                    ),
                ),
            ),
        );
    }

    /**
     * Return whether the cookie tables have changed.
     *
     * @param array $prev_settings Previous settings.
     * @param array $new_settings  New settings.
     *
     * @return bool
     */
    private function are_cookie_tables_changed( array $prev_settings, array $new_settings ): bool {
        if ( empty( $prev_settings ) ) {
            return true;
        }

        $prev_cookie_table = $prev_settings['pressidiumOptions']['cookieTable'];
        $new_cookie_table = $new_settings['pressidiumOptions']['cookieTable'];

        $cookie_categories = array( 'necessary', 'analytics', 'targeting', 'preferences' );

        foreach ( $cookie_categories as $category ) {
            if ( $prev_cookie_table[ $category ] != $new_cookie_table[ $category ] ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the revision to set in the settings.
     *
     * @param array $new_settings New settings.
     *
     * @return int
     */
    private function maybe_increment_revision( array $new_settings ): int {
        $prev_settings = Emoji::decode_array( $this->settings->get() );
        $revision      = $prev_settings['revision'] ?? 1;

        if ( $this->are_cookie_tables_changed( $prev_settings, $new_settings ) ) {
            $revision += 1;
        }

        return $revision;
    }

    /**
     * Flush rewrite rules if Google Tag Gateway proxy setting changed.
     *
     * @param array $new_settings New settings.
     *
     * @return void
     */
    private function maybe_flush_rewrite_rules( array $new_settings ): void {
        $prev_settings = Emoji::decode_array( $this->settings->get() );

        $prev_tag_gateway_proxy_enabled = $prev_settings['pressidiumOptions']['googleTagGateway']['proxyEnabled'] ?? false;
        $new_tag_gateway_proxy_enabled  = $new_settings['pressidiumOptions']['googleTagGateway']['proxyEnabled'] ?? false;

        if ( $prev_tag_gateway_proxy_enabled !== $new_tag_gateway_proxy_enabled ) {
            flush_rewrite_rules();
        }
    }

    /**
     * Migrate the given settings to the latest version, if necessary.
     *
     * @param array $settings Settings to migrate.
     *
     * @return array
     */
    private function maybe_migrate( array $settings ): array {
        $migrator          = new Migrator( $settings );
        $migrated_settings = $migrator->maybe_migrate();

        return $migrated_settings;
    }

    /**
     * Update settings.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function update_settings( WP_REST_Request $request ) {
        $settings = $request->get_param( 'settings' );
        $nonce    = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Updating settings failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $settings = $this->maybe_migrate( $settings );

        $settings['revision'] = $this->maybe_increment_revision( $settings );
        $settings['version']  = VERSION;

        /*
         * AI provider/model/credentials are managed exclusively via the
         * dedicated `/ai/*` REST endpoints, not the main settings form.
         * Preserve whatever is currently stored so the form save does not
         * clobber values that were just set via the AI configuration modal.
         */
        $existing_settings = $this->settings->get();
        $existing_ai       = $existing_settings['pressidiumOptions']['ai'] ?? null;

        if ( ! is_null( $existing_ai ) ) {
            if ( ! isset( $settings['pressidiumOptions'] ) || ! is_array( $settings['pressidiumOptions'] ) ) {
                $settings['pressidiumOptions'] = array();
            }

            $settings['pressidiumOptions']['ai'] = $existing_ai;
        }

        $this->maybe_flush_rewrite_rules( $settings );

        $set_successfully = $this->settings->set( $settings );

        $response = array( 'success' => false );

        if ( ! $set_successfully ) {
            $this->logger->error( 'Could not update settings on the database' );

            return rest_ensure_response( $response );
        }

        $response['success'] = true;
        $response['data']    = $settings;

        $this->logger->info( 'Updated settings successfully' );

        return rest_ensure_response( $response );
    }

    /**
     * Return current settings.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function get_settings( WP_REST_Request $request ) {
        $response = array( 'success' => false );
        $settings = Emoji::decode_array( $this->settings->get() );

        if ( empty( $settings ) ) {
            $this->logger->error( 'Could not retrieve settings from the database' );

            return rest_ensure_response( $response );
        }

        $response['success'] = true;
        $response['data']    = $this->maybe_migrate( $settings );

        return rest_ensure_response( $response );
    }

    /**
     * Delete ALL settings.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function delete_settings( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Deleting settings failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $deleted_successfully = $this->settings->remove();
        $response             = array( 'success' => $deleted_successfully );

        if ( ! $deleted_successfully ) {
            $this->logger->error( 'Could not delete settings from the database' );
        }

        $this->logger->info( 'Reset settings successfully' );
        return rest_ensure_response( $response );
    }

    /**
     * Delete ALL consent records.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function delete_consent_records( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Deleting consent records failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $deleted_successfully = $this->consents_table->clear();
        $response             = array( 'success' => $deleted_successfully );

        if ( ! $deleted_successfully ) {
            $this->logger->error( 'Could not delete consent records from the database' );
        }

        $this->logger->info( 'Consent records were deleted successfully' );
        return rest_ensure_response( $response );
    }

    /**
     * Return logs.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function get_logs( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Retrieving logs failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array(
            'success' => true,
            'data'    => $this->logs->get_logs(),
        );

        return rest_ensure_response( $response );
    }

    /**
     * Delete logs.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function delete_logs( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Deleting logs failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $deleted_successfully = $this->logs->clear();
        $response             = array( 'success' => $deleted_successfully );

        if ( ! $deleted_successfully ) {
            $this->logger->error( 'Could not clear the log file' );
        }

        $this->logger->info( 'Cleared logs successfully' );
        return rest_ensure_response( $response );
    }

    /**
     * Update consent record for a user.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function update_consent( WP_REST_Request $request ) {
        $ip_address = apply_filters(
            'pressidium_cookie_consent_rate_limit_ip_address',
            $_SERVER['REMOTE_ADDR'] ?? ''
        );

        if ( $this->rate_limiter->is_throttled( $ip_address ) ) {
            return new WP_Error(
                'too_many_requests',
                __( 'Too many requests. Please try again later.', 'pressidium-cookie-consent' ),
                array( 'status' => 429 )
            );
        }

        $settings = $this->settings->get();

        if ( ! $settings['pressidiumOptions']['recordConsents'] ) {
            $this->logger->warning( 'Attempted to update a consent record while recording was disabled' );

            return new WP_Error(
                'recording_is_disabled',
                __( 'Consent recording is disabled.', 'pressidium-cookie-consent' ),
                array( 'status' => 400 )
            );
        }

        $consent_date        = $request->get_param( 'consent_date' );
        $uuid                = $request->get_param( 'uuid' );
        $url                 = $request->get_param( 'url' );
        $user_agent          = $request->get_param( 'user_agent' );
        $necessary_consent   = $request->get_param( 'necessary_consent' );
        $analytics_consent   = $request->get_param( 'analytics_consent' );
        $targeting_consent   = $request->get_param( 'targeting_consent' );
        $preferences_consent = $request->get_param( 'preferences_consent' );

        $ip_address = $_SERVER['REMOTE_ADDR'];

        $cookie_consent = new Consent_Record();
        $cookie_consent->set_id( $uuid )
            ->set_date( $consent_date )
            ->set_url( $url )
            ->set_geo_location( $this->geo_locator->maybe_get_country_code( $ip_address ) )
            ->set_ip_address( $ip_address )
            ->set_user_agent( $user_agent )
            ->set_necessary_consent( $necessary_consent )
            ->set_analytics_consent( $analytics_consent )
            ->set_targeting_consent( $targeting_consent )
            ->set_preferences_consent( $preferences_consent );

        $updated_successfully = false;

        try {
            $updated_successfully = $this->consents_table->set_consent_record( $cookie_consent );
        } catch ( Exception $exception ) {
            $this->logger->log_exception( $exception );
        }

        $response = array( 'success' => $updated_successfully );

        return rest_ensure_response( $response );
    }

    /**
     * Return (paginated) consent records.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function get_consent_records( WP_REST_Request $request ) {
        $nonce    = $request->get_param( 'nonce' );
        $page     = $request->get_param( 'page' );
        $per_page = $request->get_param( 'per_page' ) ?? 10;

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Retrieving consent records failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $number_of_rows = $this->consents_table->get_total_number_of_rows();
        $rows           = $this->consents_table->get_rows( $page, $per_page );

        $data = array(
            'success' => true,
            'data'    => array_map(
                function( $row ) {
                    $row['necessary_consent']   = (bool) $row['necessary_consent'];
                    $row['analytics_consent']   = (bool) $row['analytics_consent'];
                    $row['targeting_consent']   = (bool) $row['targeting_consent'];
                    $row['preferences_consent'] = (bool) $row['preferences_consent'];

                    // Convert UTC to WP timezone
                    $consent_date = Date_Utils::utc_to_wp_timezone( $row['consent_date'], 'Y-m-d H:i:s (e)' );
                    $created_at   = Date_Utils::utc_to_wp_timezone( $row['created_at'], 'Y-m-d H:i:s (e)' );
                    $updated_at   = Date_Utils::utc_to_wp_timezone( $row['updated_at'], 'Y-m-d H:i:s (e)' );

                    $row['consent_date'] = is_null( $consent_date ) ? $row['consent_date'] : $consent_date;
                    $row['created_at']   = is_null( $created_at ) ? $row['created_at'] : $created_at;
                    $row['updated_at']   = is_null( $updated_at ) ? $row['updated_at'] : $updated_at;

                    return $row;
                },
                $rows
            ),
        );

        $headers = array(
            'X-WP-Total'      => $number_of_rows,
            'X-WP-TotalPages' => ceil( $number_of_rows / $per_page ),
        );

        return rest_ensure_response( new WP_REST_Response( $data, 200, $headers ) );
    }

    /**
     * Export consent records to file.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function export_file( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Exporting file failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        return $this->exporter->export( $this->consents_table );
    }

    /**
     * Register REST routes.
     *
     * @return void
     */
    public function register_rest_routes(): void {
        $did_register_routes = register_rest_route(
            self::REST_NAMESPACE,
            '/settings',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_settings' ),
                'permission_callback' => '__return_true',
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/settings',
            array(
                'methods'              => 'POST',
                'callback'             => array( $this, 'update_settings' ),
                'args'                 => array(
                    'nonce'    => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'settings' => array(
                        'type'              => 'object',
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return rest_validate_value_from_schema( $param, $this->get_settings_schema(), 'settings' );
                        },
                        'sanitize_callback' => function( $param ) {
                            return rest_sanitize_value_from_schema( $param, $this->get_settings_schema(), 'settings' );
                        },
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/settings',
            array(
                'methods'             => 'DELETE',
                'callback'            => array( $this, 'delete_settings' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/logs',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_logs' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function() {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/logs',
            array(
                'methods'             => 'DELETE',
                'callback'            => array( $this, 'delete_logs' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/export',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'export_file' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            ),
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/consent',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'update_consent' ),
                'args'                => array(
                    'consent_date'      => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'uuid'              => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'url'               => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_url',
                    ),
                    'user_agent'        => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'necessary_consent' => array(
                        'type'              => 'boolean',
                        'required'          => true,
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ),
                    'analytics_consent' => array(
                        'type'              => 'boolean',
                        'required'          => true,
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ),
                    'targeting_consent' => array(
                        'type'              => 'boolean',
                        'required'          => true,
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ),
                    'preferences_consent' => array(
                        'type'              => 'boolean',
                        'required'          => true,
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ),
                ),
                'permission_callback' => '__return_true',
            ),
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/consents',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_consent_records' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'page' => array(
                        'type' => 'integer',
                    ),
                    'per_page' => array(
                        'type' => 'integer',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/consents',
            array(
                'methods'             => 'DELETE',
                'callback'            => array( $this, 'delete_consent_records' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        if ( ! $did_register_routes ) {
            $this->logger->error( 'Could not register REST route(s)' );
        }
    }

    /**
     * Return the actions to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_actions(): array {
        return array(
            'rest_api_init' => array( 'register_rest_routes' ),
        );
    }

}
