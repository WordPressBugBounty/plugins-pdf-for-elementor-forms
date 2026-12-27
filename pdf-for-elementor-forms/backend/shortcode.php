<?php
if (! defined('ABSPATH')) exit; // Exit if accessed directly
class Yeepdf_Builder_PDF_Shortcode
{
	function __construct()
	{
		add_shortcode('yeepdf_barcode', array($this, 'shortcode_barcode'));
		add_shortcode('yeepdf_barcode_new', array($this, 'shortcode_barcode_new'));
		add_shortcode('yeepdf_qrcode', array($this, 'shortcode_qrcode'));
		add_shortcode('yeepdf_qrcode_new', array($this, 'shortcode_qrcode_new'));
		add_shortcode('pdf_download', array($this, 'pdf_download'));
		$lists = self::list_shortcodes(false);
		foreach ($lists as $key => $values) {
			foreach ($values as $k => $v) {
				if (!is_array($v)) {
					$k = strtok($k, " ");
					add_shortcode($k, array($this, 'shortcode_main'));
				} else {
					foreach ($v as $kc => $vc) {
						$k = strtok($kc, " ");
						add_shortcode($kc, array($this, 'shortcode_main'));
					}
				}
			}
		}
		add_filter('yeepdf_builder_shortcode', array($this, 'builder_shortcode'));
	}
	public static function list_shortcodes($filter = true)
	{
		$shortcodes = array(
			"General" => array(
				"yeepdf_site_name" => "Site Name",
				"yeepdf_site_url" => "Site URL",
				"yeepdf_admin_email" => "Admin Email",
				"yeepdf_current_date" => "Current Date",
				"yeepdf_current_time" => "Current Time",
				"yeepdf_random_number" => "Random Number",
				"yeepdf_fontawesome unicode='f2b4'" => "Awesome Icon V6",
			),
			"User" => array(
				"yeepdf_user_login_url" => "User Login URL",
				"yeepdf_user_logout_url" => "User Logout URL",
				"yeepdf_user_id" => "User ID",
				"yeepdf_user_login" => "User Login",
				"yeepdf_user_name" => "User Name",
				"yeepdf_user_email" => "User Email",
				"yeepdf_user_url" => "User URL",
				"yeepdf_user_display_name" => "User Display Name",
			),
			"PDF" => array(
				"{PAGENO}" => "Current page number",
				"{nbpg}" => "Total page number",
				"yeepdf_dotab" => "Dottab",
				"yeepdf_dotab_content" => "Dottab content",
			),
		);
		if ($filter) {
			return apply_filters("yeepdf_shortcodes", $shortcodes);
		} else {
			return $shortcodes;
		}
	}
	function builder_shortcode($shortcodes)
	{
		$lists = self::list_shortcodes();
		foreach ($lists as $key => $values) {
			foreach ($values as $k => $v) {
				if (!is_array($v)) {
					if (strpos($k, "{") === 0) {
						$shortcodes[$k] = $k;
					} else {
						$shortcodes[$k] = do_shortcode("[" . $k . "]");
					}
				} else {
					foreach ($v as $kc => $vc) {
						if (strpos($kc, "{") === 0) {
							$shortcodes[$kc] = $kc;
						} else {
							$shortcodes[$kc] = do_shortcode("[" . $kc . "]");
						}
					}
				}
			}
		}
		return $shortcodes;
	}
	function pdf_download($atts, $content = "")
	{
		$urls = Yeepdf_Create_PDF::get_visitor_pdfs();
		if (count($urls) < 1) {
			return "";
		}
		$atts = shortcode_atts(array('number' => 0), $atts);
		$number = absint($atts['number']);
		if ($number > 0) {
			return isset($urls[$number - 1]) ? $urls[$number - 1] : "";
		}
		return end($urls);
	}
	function shortcode_main($atts, $content = "", $tag = "")
	{
		switch ($tag) {
			case "yeepdf_fontawesome":
				$atts = shortcode_atts(array(
					'unicode' => 'f2b4',
				), $atts);
				return '<span class="fontawesome">&#x' . esc_html($atts["unicode"]) . ';</span>';
				break;
			case "yeepdf_site_url":
				return site_url();
				break;
			case "yeepdf_site_name":
				if (is_multisite()) {
					$site_name = get_network()->site_name;
				} else {
					$site_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
				}
				return $site_name;
				break;
			case "yeepdf_current_date":
				return wp_date(get_option('date_format'));
				break;
			case "yeepdf_random_number":
				return wp_rand(10000, 9999999);
				break;
			case "yeepdf_current_time":
				return wp_date(get_option('time_format'));
				break;
			case "yeepdf_admin_email":
				return get_option('admin_email');
				break;
			case "yeepdf_user_login":
			case "yeepdf_user_name":
				$current_user = wp_get_current_user();
				return $current_user->user_login;
				break;
			case "yeepdf_user_email":
				$current_user = wp_get_current_user();
				return $current_user->user_email;
				break;
			case "yeepdf_user_url":
				return site_url();
				break;
			case "yeepdf_user_display_name":
				$current_user = wp_get_current_user();
				return $current_user->display_name;
				break;
			case "yeepdf_user_login_url":
				return '<a href="' . wp_login_url() . '"> ' . esc_html__('Log in', 'pdf-for-woocommerce') . ' </a>'; //phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				break;
			case "yeepdf_user_logout_url":
				return '<a href="' . wp_logout_url(home_url()) . '"> ' . esc_html__('Log out', 'pdf-for-woocommerce') . ' </a>'; //phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				break;
			case "yeepdf_dotab":
				$atts = shortcode_atts(array(
					'outdent' => 0,
				), $atts);
				if (is_admin()) {
					return '<span class="dotab">..........</span>';
				} else {
					$outdent = esc_html($atts["outdent"]);
					return '<dottab outdent="' . $outdent . '" />';
				}
			case "yeepdf_dotab_content":
				$content = wp_kses_post($content);
				return '<span class="dotab_content">' . $content . '</span>';
				break;
			case "yeepdf_user_id":
				return $this->get_ip();
				break;
			case "yeepdf_images_1":
				$images = "";
				$atts = shortcode_atts(array(
					'width' => 'auto',
					'height' => 'auto',
				), $atts);
				$width = esc_html($atts["width"]);
				$height = esc_html($atts["height"]);
				if (is_numeric($height)) {
					$height .= "px";
				}
				if (is_numeric($width)) {
					$width .= "px";
				}
				if ($content != "") {
					$fields = explode(",", $content);
					foreach ($fields as $field) {
						$field = str_replace('"', "'", $field);
						$images .= '<img src="' . $field . '" style="width: ' . $width . '; height: ' . $height . '" />';
					}
				}
				return $images;
				break;
			default:
				return $tag;
				break;
		}
	}
	/** The plain text to encode: submitted values reach the document as HTML ("Tom &amp; Jerry", <br />). */
	private static function code_text($content)
	{
		$content = preg_replace('/<br\s*\/?>\s*/i', "\n", do_shortcode((string) $content));
		return trim(html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES, 'UTF-8'));
	}
	/** A 1x1 transparent PNG: an empty field leaves an empty space instead of stopping the form. */
	private static function empty_image()
	{
		return 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
	}
	private static function qrcode_image($content)
	{
		$text = self::code_text($content);
		return $text === "" ? self::empty_image() : Yeekitqrcode::png($text, '*');
	}
	private static function barcode_image($content)
	{
		// Code 128 holds plain ASCII only.
		$text = trim(preg_replace('/[^\x20-\x7E]/', '', remove_accents(self::code_text($content))));
		if ($text === "") {
			return self::empty_image();
		}
		$generator = new Picqer\Barcode\BarcodeGeneratorPNG();
		return base64_encode($generator->getBarcode($text, $generator::TYPE_CODE_128));
	}
	function shortcode_qrcode($atts, $content = "")
	{
		return '<div class="text-content"><img class="qrcode" src="data:image/png;base64,' . self::qrcode_image($content) . '"></div>';
	}
	function shortcode_qrcode_new($atts, $content = "")
	{
		return 'data---image/png;base64,' . self::qrcode_image($content);
	}
	function shortcode_barcode($atts, $content = "")
	{
		return '<img class="barcode" src="data:image/png;base64,' . self::barcode_image($content) . '">';
	}
	function shortcode_barcode_new($atts, $content = "")
	{
		return 'data---image/png;base64,' . self::barcode_image($content);
	}
	function get_ip()
	{
		$ip = false;
		if (! empty($_SERVER['HTTP_X_REAL_IP'])) {
			$ip = filter_var(wp_unslash($_SERVER['HTTP_X_REAL_IP']), FILTER_VALIDATE_IP); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
		} elseif (! empty($_SERVER['HTTP_CLIENT_IP'])) {
			$ip = filter_var(wp_unslash($_SERVER['HTTP_CLIENT_IP']), FILTER_VALIDATE_IP); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
		} elseif (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$ips = explode(',', wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
			if (is_array($ips)) {
				$ip = filter_var($ips[0], FILTER_VALIDATE_IP);
			}
		} elseif (! empty($_SERVER['REMOTE_ADDR'])) {
			$ip = filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
		}
		$ip       = false !== $ip ? $ip : '127.0.0.1';
		$ip_array = explode(',', $ip);
		$ip_array = array_map('trim', $ip_array);
		return sanitize_text_field(apply_filters('pdf_get_ip', $ip_array[0])); //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}
}
new Yeepdf_Builder_PDF_Shortcode;
