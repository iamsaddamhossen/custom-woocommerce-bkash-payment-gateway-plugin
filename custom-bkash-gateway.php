<?php
/*
Plugin Name: Custom bKash Gateway
Description: Adds bKash payment gateway for WooCommerce (required for outside Dhaka)
Version: 1.0
Author: Saddam
*/

if (!defined('ABSPATH')) exit;

add_filter('woocommerce_payment_gateways', function($gateways){
    $gateways[] = 'WC_Gateway_Bkash';
    return $gateways;
});

add_action('plugins_loaded', function(){

    if (!class_exists('WC_Payment_Gateway')) return;

    class WC_Gateway_Bkash extends WC_Payment_Gateway {

        public function __construct() {
            $this->id                 = 'bkash';
            $this->method_title       = 'bKash';
            $this->method_description = 'Pay via bKash for outside Dhaka';
            $this->has_fields         = true;

            $this->init_form_fields();
            $this->init_settings();

            $this->title       = $this->get_option('title');
            $this->description = $this->get_option('description');

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
        }

        public function init_form_fields() {
            $this->form_fields = [
                'enabled' => [
                    'title'   => 'Enable/Disable',
                    'type'    => 'checkbox',
                    'label'   => 'Enable bKash',
                    'default' => 'yes'
                ],
                'title' => [
                    'title'   => 'Title',
                    'type'    => 'text',
                    'default' => 'bKash'
                ],
                'description' => [
                    'title'   => 'Description',
                    'type'    => 'textarea',
                    'default' => 'Pay via bKash (required for outside Dhaka)'
                ]
            ];
        }

        public function payment_fields() {
            echo '<p>Enter your bKash number (required for outside Dhaka):</p>';
            woocommerce_form_field('bkash_number', [
                'type'     => 'text',
                'label'    => 'bKash Number',
                'required' => true,
                'id'       => 'bkash_number_field'
            ], '');
        }

        public function process_payment($order_id) {
            $order = wc_get_order($order_id);

            if (!empty($_POST['bkash_number'])) {
                update_post_meta($order_id, '_bkash_number', sanitize_text_field($_POST['bkash_number']));
            }

            $order->update_status('on-hold', 'Awaiting bKash payment');
            wc_reduce_stock_levels($order_id);
            WC()->cart->empty_cart();

            return [
                'result'   => 'success',
                'redirect' => $this->get_return_url($order)
            ];
        }
    }

}, 11);

// Force bKash for outside Dhaka
add_filter('woocommerce_available_payment_gateways', function($gateways){
    if (!is_checkout()) return $gateways;

    $district = '';

    if (isset($_POST['billing_district'])) {
        $district = strtolower($_POST['billing_district']);
    } elseif (WC()->customer) {
        $district = strtolower(WC()->customer->get_meta('_billing_district'));
    }

    if ($district && $district !== 'dhaka') {
        unset($gateways['cod']);
        if (!isset($gateways['bkash'])) {
            $gateways['bkash'] = new WC_Gateway_Bkash();
        }
    }

    return $gateways;
});