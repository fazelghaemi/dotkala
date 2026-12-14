<?php
/**
 * Shortcode Modal Template
 * 
 * @package BebanStore
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
?>

<div id="readystore-shortcode-modal" class="readystore-shortcode-modal">
    <div class="readystore-modal-overlay"></div>
    <div class="readystore-modal-content">
        <div class="readystore-modal-header">
            <h3 class="readystore-modal-title"></h3>
            <button type="button" class="readystore-modal-close">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M15 15L1 1" stroke="#3C3D45" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M1 15L15 1" stroke="#3C3D45" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
        <div class="readystore-modal-body">
            <div class="readystore-shortcode-box">
                <code class="readystore-shortcode-code"></code>
                <button type="button" class="readystore-copy-shortcode">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M16 12.9V17.1C16 20.6 14.6 22 11.1 22H6.9C3.4 22 2 20.6 2 17.1V12.9C2 9.4 3.4 8 6.9 8H11.1C14.6 8 16 9.4 16 12.9Z" stroke="#292D32" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M22 6.9V11.1C22 14.6 20.6 16 17.1 16H16V12.9C16 9.4 14.6 8 11.1 8H8V6.9C8 3.4 9.4 2 12.9 2H17.1C20.6 2 22 3.4 22 6.9Z" stroke="#292D32" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
            <div class="readystore-shortcode-description"></div>
        </div>
    </div>
</div> 