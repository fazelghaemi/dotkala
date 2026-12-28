<?php
if (!defined('ABSPATH')) {
    exit;
}

class BebanStore_Checkout_Fields_Manager extends BebanStore_Feature {
    /**
     * Fields to manage
     * 
     * @var array
     */
    private $managed_fields = array(
        'company',
        'country',
        'state',
        'city',
        'address_1',
        'address_2',
        'postcode'
    );

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'checkout_fields_manager',
            __('مدیریت فیلدهای صفحه تسویه حساب', 'readystore'),
            __('امکان مدیریت و سفارشی‌سازی فیلدهای صفحه تسویه حساب ووکامرس', 'readystore')
        );
    }

    /**
     * Register hooks
     */
    protected function register_hooks() {
        // Hook into WooCommerce checkout fields
        add_filter('woocommerce_checkout_fields', array($this, 'apply'), 999);
        
        // Hook into billing fields
        add_filter('woocommerce_billing_fields', array($this, 'apply_billing_fields'), 999);
        
        // Hook into shipping fields
        add_filter('woocommerce_shipping_fields', array($this, 'apply_shipping_fields'), 999);
        
        // Hook into address fields
        add_filter('woocommerce_default_address_fields', array($this, 'apply_address_fields'), 999);
        add_filter('woocommerce_get_country_locale', array($this, 'apply_country_locale'), 999);
        
        // WooCommerce validates the final required flags and handles "ship to a different
        // address" itself. A second POST validator would reject valid billing-only orders.
    }

    /**
     * Get feature settings
     * 
     * @return array
     */
    public function get_settings() {
        $options = get_option('readystore_options', array());
        return isset($options['feature_settings']['checkout_fields_manager']) 
            ? $options['feature_settings']['checkout_fields_manager'] 
            : array();
    }

    /**
     * Apply settings to checkout fields
     * 
     * @param array $fields
     * @return array
     */
    public function apply($fields) {
        if (!is_array($fields)) {
            return $fields;
        }

        $settings = $this->get_settings();

        foreach ($this->managed_fields as $field) {
            if (!isset($settings[$field]) || $settings[$field] === 'default') {
                continue; // Skip if setting is 'default' (no change)
            }

            $setting = $settings[$field];

            foreach (array('billing', 'shipping') as $group) {
                // WooCommerce billing/shipping hooks use prefixed keys. Keep support
                // for an unprefixed map supplied by an integration as well.
                foreach (array($group . '_' . $field, $field) as $key) {
                    if (!isset($fields[$group][$key])) {
                        continue;
                    }
                    if ($setting === 'hidden') {
                        unset($fields[$group][$key]);
                    } else {
                        $fields[$group][$key] = $this->modify_field($fields[$group][$key], $setting);
                    }
                }
            }
        }

        return $fields;
    }

    /**
     * Apply settings to billing fields
     * 
     * @param array $fields
     * @return array
     */
    public function apply_billing_fields($fields) {
        return $this->apply(array('billing' => $fields))['billing'];
    }

    /**
     * Apply settings to shipping fields
     * 
     * @param array $fields
     * @return array
     */
    public function apply_shipping_fields($fields) {
        return $this->apply(array('shipping' => $fields))['shipping'];
    }

    /**
     * Apply settings to address fields
     * 
     * @param array $fields
     * @return array
     */
    public function apply_address_fields($fields) {
        $settings = $this->get_settings();
        
        foreach ($this->managed_fields as $field) {
            if (isset($settings[$field]) && isset($fields[$field])) {
                if ($settings[$field] === 'default') {
                    continue; // Skip if setting is 'default' (no change)
                }
                
                if ($settings[$field] === 'hidden') {
                    unset($fields[$field]);
                } else {
                    $fields[$field] = $this->modify_field($fields[$field], $settings[$field]);
                }
            }
        }
        
        return $fields;
    }

    /**
     * Modify field based on setting
     * 
     * @param array $field
     * @param string $setting
     * @return array
     */
    private function modify_field($field, $setting) {
        $classes = array_diff((array) ($field['label_class'] ?? array()), array('optional', 'required'));
        switch ($setting) {
            case 'optional':
                $field['required'] = false;
                $field['hidden'] = false;
                $field['label_class'] = array_values(array_merge($classes, array('optional')));
                return $field;
            
            case 'required':
                $field['required'] = true;
                $field['hidden'] = false;
                $field['label_class'] = array_values(array_merge($classes, array('required')));
                return $field;
            
            default:
                return $field;
        }
    }

    /** Country locale metadata is also consumed by the native Checkout Block. */
    public function apply_country_locale($locale) {
        $settings = $this->get_settings();
        foreach (array_keys(WC()->countries->get_countries()) as $country) {
            foreach ($this->managed_fields as $field) {
                // The block owns the country selector because it controls shipping and tax.
                if ('country' === $field || !isset($settings[$field]) || !in_array($settings[$field], array('hidden', 'optional', 'required'), true)) {
                    continue;
                }
                $locale[$country][$field]['hidden'] = 'hidden' === $settings[$field];
                $locale[$country][$field]['required'] = 'required' === $settings[$field];
            }
        }
        return $locale;
    }

}
