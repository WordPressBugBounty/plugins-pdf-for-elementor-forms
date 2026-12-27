<?php
if (!defined('ABSPATH'))
	exit; // Exit if accessed directly
use Elementor\Plugin;

class Yeepdf_Creator_form_widget_Backend
{
	/** PDFs created by this request: array( path, url, attach, emails ). */
	private static $pdfs = array();
	private $submission_id = 0;
	private $pdf_id = "";
	function __construct()
	{
		add_filter("yeepdf_shortcodes", array($this, "add_shortcode"));
		add_action("yeepdf_head_settings", array($this, "add_head_settings"));
		add_action('save_post_yeepdf', array($this, 'save_metabox'), 10, 2);
		add_action('elementor_pro/forms/process', array($this, 'send_data'), 11, 2);
		add_action('elementor_pro/forms/actions/after_run', array($this, 'remember_submission'), 10, 2);
		add_action('elementor_pro/forms/new_record', array($this, 'submit_update_data'));
		add_action('yeepdf_el_delete_pdf', array(__CLASS__, 'delete_pdf_file'));
		add_action('admin_enqueue_scripts', array($this, 'add_libs'));
		add_action('wp_ajax_yeepdf_el_get_entries', array($this, "yeepdf_el_get_entries"));
		add_filter('yeepdf_builder_shortcode', array($this, 'builder_shortcode'));
		add_filter('yeepdf_output_html', array($this, 'yeepdf_output_html'), 10, 2);
		//add_filter( 'yeepdf_el_format_input',array($this,"yeepdf_el_format_input"),10,2);
		add_filter("yeepdf_setup_id", array($this, "yeepdf_setup_id"), 10, 2);
		add_filter("yeepdf_setup_type", array($this, "yeepdf_setup_type"));
		add_filter("yeepdf_setup_forms", array($this, "yeepdf_setup_forms"), 10, 2);
	}
	function yeepdf_setup_type($type)
	{
		return "elementor";
	}
	function yeepdf_setup_id($value, $post_id)
	{
		$form_id = get_post_meta($post_id, '_pdfcreator_formwidget', true);
		if ($form_id != "") {
			return $form_id;
		}
		$check = get_option("yeepdf_elementor_forms_setup");
		if ($check == $post_id) {
			return 0;
		}
		return $value;
	}
	function yeepdf_setup_forms($forms, $post_id)
	{
		$lists_form = $this->get_list_forms();
		foreach ($lists_form as $form) {
			$document = Plugin::$instance->documents->get($form->ID);
			if (!$document) {
				continue;
			}
			$data = $document->get_elements_data();
			if (empty($data)) {
				continue;
			}
			$found_forms = array();
			$this->find_elementor_forms($data, $form->ID, $found_forms);
			foreach ($found_forms as $found_form) {
				$forms[$found_form["id"]] = esc_html($found_form["title"] . ' (' . $form->post_title . ')');
			}
		}
		return $forms;
	}
	function yeepdf_el_format_input($value, $field)
	{
		if (isset($field["type"]) && $field["type"] == "checkbox" && $value != "") {
			$html = "<ul>";
			$datas_li = explode(",", $value);
			foreach ($datas_li as $vl) {
				$vl = trim($vl);
				$html .= '<li>' . $vl . '</li>';
			}
			$html .= "</ul>";
			return $html;
		}
		return $value;
	}
	function builder_shortcode($shortcodes)
	{
		global $post, $wpdb;
		if ((isset($post->post_type) && $post->post_type == "yeepdf") || (isset($_GET["post_type"]) && $_GET["post_type"] == "yeepdf")) { //phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$id_entry = "";
			if (isset($post->ID)) {
				$id_entry = get_post_meta($post->ID, '_pdfcreator_formwidget_entry', true);
			}
			if ($id_entry != "" && $id_entry != 0) {
				$table_e_submissions_vl = $wpdb->prefix . "e_submissions_values";
				$results = $wpdb->get_results( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$wpdb->prepare(
						"SELECT * FROM $table_e_submissions_vl WHERE submission_id = %d", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$id_entry
					),
					ARRAY_A
				);
				foreach ($results as $rs) {
					$shortcodes["field id='" . $rs['key'] . "'"] = $rs["value"];
				}
			}
		}
		return $shortcodes;
	}
	function yeepdf_output_html($html, $data_attrs)
	{
		global $wpdb;
		$template_id = $data_attrs["id_template"];
		// The entry holds what a visitor submitted: only show it to someone who may edit this template.
		if (!current_user_can('edit_post', $template_id)) {
			return $html;
		}
		$id_entry = get_post_meta($template_id, '_pdfcreator_formwidget_entry', true);
		if ($id_entry != "" && $id_entry != 0) {
			$shortcodes = array();
			$table_e_submissions_vl = $wpdb->prefix . "e_submissions_values";
			$results = $wpdb->get_results( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$wpdb->prepare(
					"SELECT * FROM $table_e_submissions_vl WHERE submission_id = %d", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$id_entry
				),
				ARRAY_A
			);
			foreach ($results as $rs) {
				$shortcodes["[field id='" . $rs['key'] . "']"] = nl2br(esc_html(html_entity_decode((string) $rs["value"], ENT_QUOTES, 'UTF-8')));
			}
			$html = str_replace(array_keys($shortcodes), array_values($shortcodes), $html);
		}
		return $html;
	}
	/** Entries hold visitors' data: editors and up only, as authors may also create templates. */
	private function can_read_entries()
	{
		return current_user_can('edit_others_posts');
	}
	function yeepdf_el_get_entries()
	{
		global $wpdb;
		check_ajax_referer('yeepdf_el_get_entries', '_nonce');
		if (!$this->can_read_entries()) {
			die();
		}
		$table_e_submissions = $wpdb->prefix . "e_submissions";
		$form_ids = isset($_POST["form_ids"]) ? sanitize_text_field(wp_unslash($_POST["form_ids"])) : "";
		$form_ids_a = explode("-", $form_ids);
		if (count($form_ids_a) < 2) {
			die();
		}
		$id_form = $form_ids_a["0"];
		$results = $wpdb->get_results( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->prepare(
				"SELECT id,created_at FROM $table_e_submissions WHERE element_id = %s AND type = %s ORDER BY id DESC LIMIT 20", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$id_form,
				"submission"
			),
			ARRAY_A
		);
		if (count($results) > 0) {
			foreach ($results as $rs) {
				?>
				<option value="<?php echo esc_attr($rs["id"]) ?>">
					<?php echo esc_html($rs["created_at"]) ?>
				</option>
				<?php
			}
		}
		die();
	}
	function add_libs()
	{
		global $post;
		$add_libs = false;
		if ((isset($post->post_type) && $post->post_type == "yeepdf") || (isset($_GET["post_type"]) && $_GET["post_type"] == "yeepdf")) { //phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$add_libs = true;
		}
		$add_libs = apply_filters("yeepdf_add_libs", $add_libs);
		if ($add_libs) {
			wp_enqueue_script('yeepdf_pdf_el_script', YEEPDF_ELEMENTOR_PDF_PLUGIN_URL . "elementor/pdf-el-backend.js", array("jquery"), "7.2.2");
			wp_localize_script("yeepdf_pdf_el_script", 'yeepdf_el', array('nonce' => wp_create_nonce('yeepdf_el_get_entries')));
		}
	}
	function elementor_conditional_logic_check_single($value_id, $operator, $value)
	{
		$rs = false;
		switch ($operator) {
			case "==":
				if ($value_id == $value) {
					$rs = true;
				}
				break;
			case "!=":
				if ($value_id != $value) {
					$rs = true;
				}
				break;
			case "e":
				if ($value_id == "") {
					$rs = true;
				}
				break;
			case "!e":
				if ($value_id != "") {
					$rs = true;
				}
				break;
			case "c":
				if (str_contains($value_id, $value)) {
					$rs = true;
				}
				break;
			case "!c":
				if (!str_contains($value_id, $value)) {
					$rs = true;
				}
				break;
			case "^":
				if (str_starts_with($value_id, $value)) {
					$rs = true;
				}
				break;
			case "~":
				if (str_ends_with($value_id, $value)) {
					$rs = true;
				}
				break;
			case ">":
				if ($value_id > $value) {
					$rs = true;
				}
				break;
			case "<":
				if ($value_id < $value) {
					$rs = true;
				}
				break;
			case "array":
				$values = array_map('trim', explode(',', $value));
				if (in_array($value_id, $values)) {
					$rs = true;
				}
				break;
			case "!array":
				$values = array_map('trim', explode(',', $value));
				if (!in_array($value_id, $values)) {
					$rs = true;
				}
				break;
			case "array_contain":
				$values = array_map('trim', explode(',', $value));
				foreach ($values as $vl) {
					if (str_contains($value_id, $vl)) {
						$rs = true;
					}
				}
				break;
			case "!array_contain":
				$values = array_map('trim', explode(',', $value));
				$rs = true;
				foreach ($values as $vl) {
					if (str_contains($value_id, $vl)) {
						$rs = false;
					}
				}
				break;
			default:
				break;
		}
		return $rs;
	}
	protected function get_control_id($control_id)
	{
		return $control_id . $this->pdf_id;
	}
	function check_conditional_logic($record)
	{
		$settings = $record->get('form_settings');
		$send_status = true;
		if (isset($settings[$this->get_control_id('pdf_conditional_logic')]) && $settings[$this->get_control_id('pdf_conditional_logic')] == "yes") {
			$display = $settings[$this->get_control_id('pdf_conditional_logic_display')];
			$trigger = $settings[$this->get_control_id('pdf_conditional_logic_trigger')];
			$datas = $settings[$this->get_control_id('pdf_conditional_logic_datas')];
			$rs = array();
			$form_fields = $record->get("fields");
			foreach ($datas as $logic_key => $logic_values) {
				if (isset($form_fields[$logic_values["conditional_logic_id"]])) {
					$value_id = $form_fields[$logic_values["conditional_logic_id"]]["value"];
					if (is_array($value_id)) {
						$value_id = implode(", ", $value_id);
					}
				} else {
					$value_id = $logic_values["conditional_logic_id"];
				}
				$operator = $logic_values["conditional_logic_operator"];
				$value = $logic_values["conditional_logic_value"];
				$rs[] = $this->elementor_conditional_logic_check_single($value_id, $operator, $value);
			}
			if ($trigger == "ALL") {
				$check_rs = true;
				foreach ($rs as $fkey => $fvalue) {
					if ($fvalue == false) {
						$check_rs = false;
						break;
					}
				}
			} else {
				$check_rs = false;
				foreach ($rs as $fkey => $fvalue) {
					if ($fvalue == true) {
						$check_rs = true;
						break;
					}
				}
			}
			if ($display == "show") {
				if ($check_rs == true) {
					$send_status = true;
				} else {
					$send_status = false;
				}
			} else {
				if ($check_rs == true) {
					$send_status = false;
				} else {
					$send_status = true;
				}
			}
		}
		return $send_status;
	}
	function send_data($record, $ajax_handler)
	{
		$raw_fields = $record->get('fields');
		$form_data = array();
		foreach ($raw_fields as $id => $field) {
			$form_data["[field id='" . $id . "']"] = apply_filters("yeepdf_el_format_input", $field['value'], $field);
		}
		self::$pdfs = array();
		$actions = (array) $record->get_form_settings('submit_actions');
		for ($i = 1; $i < 11; $i++) {
			$this->pdf_id = $i == 1 ? "" : "_" . $i;
			$template = $record->get_form_settings($this->get_control_id("template_pdf"));
			if (!is_numeric($template) || $template < 1) {
				continue;
			}
			// Up to 7.2.1 "PDF 9" was saved with the name of "PDF 3".
			$is_on = in_array('pdf_creator' . ($i == 1 ? "" : $i), $actions, true) || ($i == 9 && in_array('pdf_creator3', $actions, true));
			if (!$is_on || !$this->check_conditional_logic($record)) {
				continue;
			}
			$emails = $record->replace_setting_shortcodes((string) $record->get_form_settings($this->get_control_id('attach_email_pdf_list')));
			$emails = $this->replace_setting_shortcodes($emails, $form_data);
			$pdf = $this->add_pdf(
				(string) $record->get_form_settings($this->get_control_id('name_pdf')),
				(string) $record->get_form_settings($this->get_control_id('password_pdf')),
				$template,
				$form_data,
				$record,
				$record->get_form_settings($this->get_control_id('save_dropbox'))
			);
			if (empty($pdf["path"])) {
				continue;
			}
			$pdf["attach"] = $record->get_form_settings($this->get_control_id('attach_email_pdf')) == "yes";
			$pdf["emails"] = self::parse_emails($emails);
			self::$pdfs[] = $pdf;
		}
		if (count(self::$pdfs) < 1) {
			return;
		}
		add_filter('wp_mail', [$this, 'wp_mail']);
		add_action('elementor_pro/forms/new_record', [$this, 'remove_wp_mail_filter'], 5);
		if (get_option("pdf_creator_save_pdf") == "yes") {
			if (in_array('yeepdf_redirect_pdf', $actions, true)) {
				// The visitor is about to open the file: keep it for an hour.
				foreach (self::$pdfs as $pdf) {
					wp_schedule_single_event(time() + HOUR_IN_SECONDS, 'yeepdf_el_delete_pdf', array($pdf["path"]));
				}
			} else {
				add_action('shutdown', array(__CLASS__, 'delete_request_pdfs'), 1);
			}
		}
	}
	/** The link of the last PDF this request created, or "". */
	public static function get_request_url()
	{
		$last = end(self::$pdfs);
		return $last ? $last["url"] : "";
	}
	public static function delete_request_pdfs()
	{
		foreach (self::$pdfs as $pdf) {
			self::delete_pdf_file($pdf["path"]);
		}
	}
	/** Deletes one PDF and the random folder it was alone in; never anything else. */
	public static function delete_pdf_file($path)
	{
		$path = wp_normalize_path((string) $path);
		$upload_dir = wp_upload_dir(null, false);
		$basedir = trailingslashit(wp_normalize_path($upload_dir['basedir']));
		if (strpos($path, $basedir) !== 0 || strpos($path, '..') !== false || strtolower(substr($path, -4)) !== '.pdf' || !is_file($path)) {
			return;
		}
		wp_delete_file($path);
		$folder = dirname($path);
		if (preg_match('/^[0-9a-z_]{15}$/', basename($folder)) && count((array) scandir($folder)) === 2) {
			rmdir($folder); //phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
	}
	/** "Jane <jane@example.com>, bob@example.com" or an array of such strings: a list of lower-case addresses. */
	private static function parse_emails($emails)
	{
		$list = array();
		foreach ((array) $emails as $item) {
			foreach (explode(',', (string) $item) as $email) {
				if (preg_match('/<([^>]+)>/', $email, $match)) {
					$email = $match[1];
				}
				$email = strtolower(trim($email));
				if ($email !== "") {
					$list[] = $email;
				}
			}
		}
		return $list;
	}
	function add_pdf($name, $password, $template, $form_data, $record, $save_dropbox = "no")
	{
		if ($name == "") {
			$name = "elementor-form";
		} else {
			$name = $record->replace_setting_shortcodes($name);
			$name = $this->replace_setting_shortcodes($name, $form_data);
		}
		if ($password != "") {
			$password = $record->replace_setting_shortcodes($password);
			$password = $this->replace_setting_shortcodes($password, $form_data);
		}
		$name = sanitize_file_name(html_entity_decode($name, ENT_QUOTES, 'UTF-8'));
		$data_send_settings = array(
			"id_template" => $template,
			"type" => "html",
			"name" => $name,
			"datas" => $form_data,
			"return_html" => true,
		);
		$content = Yeepdf_Create_PDF::pdf_creator_preview($data_send_settings);
		// A code sits in an image attribute: line breaks and quotes in a value would cut it off.
		$content = preg_replace_callback('/\[yeepdf_(qrcode|barcode)_new\](.*?)\[\/yeepdf_\1_new\]/s', function ($matches) use ($form_data) {
			$attribute_data = array();
			foreach ($form_data as $key => $value) {
				$attribute_data[$key] = str_replace(array("\r\n", "\r", "\n", '"', "'"), array('&#10;', '&#10;', '&#10;', '&quot;', '&#039;'), (string) $value);
			}
			return '[yeepdf_' . $matches[1] . '_new]' . $this->replace_setting_shortcodes($matches[2], $attribute_data, true) . '[/yeepdf_' . $matches[1] . '_new]';
		}, $content);
		$content = $this->replace_setting_shortcodes($content, $form_data, true);
		$content = $record->replace_setting_shortcodes($content);
		$message = $this->replace_content_shortcodes($content, $record, '<br>');
		$message = apply_filters('elementor_pro/forms/wp_mail_message', $message); //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ($name == "") {
			$name = rand(100, 999) . "-form-name";
		}
		$data_send_settings_download = array(
			"id_template" => $template,
			"type" => "upload",
			"name" => $name,
			"datas" => $form_data,
			"html" => $message,
			"password" => $password,
			"save_dropbox" => $save_dropbox == "yes",
		);
		$data_send_settings_download = apply_filters("pdf_before_render_datas", $data_send_settings_download); //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$folder_uploads = Yeepdf_Create_PDF::pdf_creator_preview($data_send_settings_download);
		return array("name" => $name, "path" => $folder_uploads["path"], "url" => $folder_uploads["url"]);
	}
	/** The id of the entry "Collect Submissions" has just saved. */
	function remember_submission($action, $exception = null)
	{
		if ($exception || !is_object($action) || $action->get_name() !== 'save-to-database') {
			return;
		}
		try {
			$property = new ReflectionProperty($action, 'submission_id');
			$property->setAccessible(true);
			$this->submission_id = (int) $property->getValue($action);
		} catch (\ReflectionException $e) {
			$this->submission_id = 0;
		}
	}
	function submit_update_data($record)
	{
		if (!method_exists('Yeepdf_Create_PDF', 'remember_pdf')) {
			// Another PDF plugin loaded an older copy of the shared code: its [pdf_download] reads this option.
			update_option("pdf_download_last", self::get_request_url());
		}
		// Without "Collect Submissions" there is no entry; with "Do not save PDFs" the link would be dead.
		$actions = (array) $record->get_form_settings('submit_actions');
		if (count(self::$pdfs) < 1 || !in_array('save-to-database', $actions, true) || get_option("pdf_creator_save_pdf") == "yes") {
			return;
		}
		$submission_id = $this->submission_id ? $this->submission_id : $this->get_last_submission_id($record->get_form_settings('id'));
		if ($submission_id > 0) {
			foreach (self::$pdfs as $i => $pdf) {
				$this->add_meta_submission($submission_id, $pdf["url"], $i == 0 ? 'PDF' : 'PDF ' . ($i + 1));
			}
		}
	}
	function get_last_submission_id($form_id = null)
	{
		global $wpdb;
		$table_e_submissions = $wpdb->prefix . "e_submissions";
		if (!$form_id) {
			$datas = $wpdb->get_row("SELECT * FROM $table_e_submissions ORDER BY id DESC", ARRAY_A); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		} else {
			$datas = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_e_submissions WHERE element_id = %s ORDER BY id DESC", $form_id), ARRAY_A); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		}
		if (isset($datas["id"])) {
			return $datas["id"];
		} else {
			return null;
		}
	}
	function add_meta_submission($submission_id, $link, $key = 'PDF')
	{
		global $wpdb;
		$table_e_submissions_meta = $wpdb->prefix . "e_submissions_values";
		$wpdb->insert( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$table_e_submissions_meta,
			array(
				'submission_id' => $submission_id,
				'key' => $key,
				'value' => $link,
			),
			array(
				'%d',
				'%s',
				'%s'
			)
		);
		return $wpdb->insert_id;
	}
	public function remove_wp_mail_filter()
	{
		remove_filter('wp_mail', [$this, 'wp_mail']);
	}
	public function wp_mail($args)
	{
		$to = self::parse_emails(isset($args["to"]) ? $args["to"] : "");
		$paths = array();
		foreach (self::$pdfs as $pdf) {
			if (!$pdf["attach"]) {
				continue;
			}
			$mail_list = self::parse_emails(apply_filters("yeepdf_attached_list", $pdf["emails"]));
			if (count($mail_list) < 1 || array_intersect($to, $mail_list)) {
				$paths[] = $pdf["path"];
			}
		}
		if (count($paths) > 0) {
			$attachments = isset($args['attachments']) ? $args['attachments'] : array();
			if (!is_array($attachments)) {
				$attachments = array_filter(explode("\n", str_replace("\r\n", "\n", (string) $attachments)));
			}
			foreach ($paths as $path) {
				if (!in_array($path, $attachments, true)) {
					$attachments[] = $path;
				}
			}
			$args['attachments'] = $attachments;
		}
		return $args;
	}
	private function replace_content_shortcodes($email_content, $record, $line_break)
	{
		$email_content = do_shortcode($email_content);
		$all_fields_shortcode = '[all-fields]';
		if (false !== strpos($email_content, $all_fields_shortcode)) {
			$text = '<table border="0" cellpadding="0" cellspacing="0" width="100%">';
			$style = 'padding-top: 25px;padding-bottom: 25px;border-top: 1px solid #e2e2e2;min-width: 113px;padding-right: 10px;line-height: 22px;';
			$style_first = 'padding-top: 25px;padding-bottom: 25px;min-width: 113px;padding-right: 10px;line-height: 22px;';
			$i = 0;
			foreach ($record->get('fields') as $field) {
				$formatted = $this->field_formatted($field);
				if (is_array($formatted)) {
					$formatted["value"] = self::escape_shortcodes($formatted["value"]);
					if (('textarea' === $field['type']) && ('<br>' === $line_break)) {
						$formatted["value"] = str_replace(["\r\n", "\n", "\r"], '<br />', $formatted["value"]);
					}
					if ($field["type"] == "signature") {
						$formatted["value"] = '<img src="' . $formatted["value"] . '" style="max-width: 100%;height: auto;" />';
					}
					if ($i == 0) {
						$text .= '<tr>
						<td style="' . $style_first . '"><strong>' . $formatted["title"] . '</strong></td>
						<td style="' . $style_first . '">' . $formatted["value"] . '</td>
						</tr>';
					} else {
						$text .= '<tr>
						<td style="' . $style . '"><strong>' . $formatted["title"] . '</strong></td>
						<td style="' . $style . '">' . $formatted["value"] . '</td>
						</tr>';
					}
					$i++;
				}
			}
			$text .= "</table>";
			$email_content = str_replace($all_fields_shortcode, $text, $email_content);
		}
		return $email_content;
	}
	/**
	 * The document goes through do_shortcode() after the submitted values are in it (QR codes need that), so
	 * a shortcode typed by a visitor must not run. WordPress turns &#91; back into a bracket, &#x5B; stays.
	 */
	private static function escape_shortcodes($value)
	{
		return str_replace(array('[', ']'), array('&#x5B;', '&#x5D;'), (string) $value);
	}
	public function replace_setting_shortcodes($setting, $form_data, $is_document = false)
	{
		// Shortcode can be `[field id="fds21fd"]` or `[field title="Email" id="fds21fd"]`, multiple shortcodes are allowed
		return preg_replace_callback("/(\[field[^]]*id=[\"'](\w+)[\"'][^]]*\])/", function ($matches) use ($form_data, $is_document) {
			$value = '';
			if (isset($form_data["[field id='" . $matches[2] . "']"])) {
				$src = (string) $form_data["[field id='" . $matches[2] . "']"];
				$value = $src;
				preg_match('/(src=["\'](.*?)["\'])/', $src, $match);
				if (isset($match[0])) {
					$split = preg_split('/["\']/', $match[0]);
					$src = $split[1];
					$value = $src;
				}
			}
			return $is_document ? nl2br(self::escape_shortcodes($value)) : $value;
		}, $setting);
	}
	private function field_formatted($field)
	{
		$formatted = '';
		if (!empty($field['title'])) {
			$formatted = array("title" => $field['title'], "value" => $field['value']);
		} elseif (!empty($field['value'])) {
			$formatted = array("title" => $field['value'], "value" => $field['value']);
		}
		return $formatted;
	}
	function get_list_forms()
	{
		global $wpdb;
		$lists_form = $wpdb->get_results("SELECT $wpdb->postmeta.meta_value, $wpdb->posts.ID, $wpdb->posts.post_title FROM $wpdb->postmeta INNER JOIN $wpdb->posts ON $wpdb->posts.ID = $wpdb->postmeta.post_id  WHERE $wpdb->postmeta.meta_key = '_elementor_data'  AND $wpdb->posts.post_status = 'publish'"); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $lists_form;
	}
	private function find_elementor_forms($elements, $post_id, &$found_forms)
	{
		foreach ($elements as $element) {
			if (isset($element['elType'], $element['widgetType']) && 'widget' === $element['elType'] && 'form' === $element['widgetType']) {
				$form_id = $element['id'] . '-' . $post_id;
				$form_name = !empty($element['settings']['form_name']) ? $element['settings']['form_name'] : 'Unnamed Form';
				$found_forms[] = [
					'id' => $form_id,
					'title' => $form_name . ' - ' . $element['id']
				];
			}
			if (!empty($element['elements'])) {
				$this->find_elementor_forms($element['elements'], $post_id, $found_forms);
			}
		}
	}
	function add_head_settings($post)
	{
		global $wpdb;
		$lists_pages = $this->get_list_forms();
		$current_form_id = get_post_meta($post->ID, '_pdfcreator_formwidget', true);
		$all_forms = [];
		foreach ($lists_pages as $page) {
			$document = \Elementor\Plugin::$instance->documents->get($page->ID);
			if (!$document)
				continue;
			$data = $document->get_elements_data();
			if (empty($data))
				continue;
			$page_forms = [];
			$this->find_elementor_forms($data, $page->ID, $page_forms);
			foreach ($page_forms as $f) {
				$f['page_title'] = $page->post_title;
				$all_forms[] = $f;
			}
		}
		?>
		<div class="yeepdf-testting-order">
			<select name="pdfcreator_formwidget" class="builder_pdf_woo_testing pdfcreator_formwidget">
				<option value="-1"><?php esc_html_e("---Elementor Form---", "pdf-for-elementor-forms") ?></option>
				<?php foreach ($all_forms as $form): ?>
					<option value="<?php echo esc_attr($form['id']); ?>" <?php selected($current_form_id, $form['id']); ?>>
						<?php echo esc_html($form['title'] . ' (' . $form['page_title'] . ')'); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<select name="pdfcreator_formwidget_entry" id="pdfcreator_formwidget_entry">
				<option value="0"><?php esc_html_e("Sample to show", "pdf-for-elementor-forms") ?></option>
				<?php
				if (!empty($current_form_id) && $this->can_read_entries()) {
					$form_parts = explode("-", $current_form_id);
					if (count($form_parts) > 1) {
						$element_id = $form_parts[0];
						$table_e_submissions = $wpdb->prefix . "e_submissions";
						$results = $wpdb->get_results($wpdb->prepare( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
							"SELECT id, created_at FROM $table_e_submissions WHERE element_id = %s AND type = 'submission' ORDER BY id DESC LIMIT 20", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							$element_id
						));
						$current_entry = get_post_meta($post->ID, '_pdfcreator_formwidget_entry', true);
						foreach ($results as $rs) {
							printf(
								'<option value="%s" %s>%s</option>',
								esc_attr($rs->id),
								selected($current_entry, $rs->id, false),
								esc_html($rs->created_at)
							);
						}
					}
				}
				?>
			</select>
		</div>
		<?php
	}
	function save_metabox($post_id, $post)
	{
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}
		if (isset($_POST['pdfcreator_formwidget'])) { //phpcs:ignore WordPress.Security.NonceVerification.Missing
			$id = sanitize_text_field(wp_unslash($_POST['pdfcreator_formwidget'])); //phpcs:ignore WordPress.Security.NonceVerification.Missing
			if (isset($_POST['pdfcreator_formwidget_entry']) && $this->can_read_entries()) { //phpcs:ignore WordPress.Security.NonceVerification.Missing
				$entry = sanitize_text_field(wp_unslash($_POST['pdfcreator_formwidget_entry'])); //phpcs:ignore WordPress.Security.NonceVerification.Missing
				update_post_meta($post_id, '_pdfcreator_formwidget_entry', $entry);
			}
			update_post_meta($post_id, '_pdfcreator_formwidget', $id);
		}
	}
	/**
	 * Adds Elementor Form fields as shortcodes for PDF templates.
	 * * @param array $shortcode Existing shortcodes array.
	 * @return array Updated shortcodes array.
	 */
	public function add_shortcode($shortcode)
	{
		$inner_shortcode["all-fields"] = "All Submitted Fields";
		// Attempt to get the current Post ID from the URL or global state
		$post_id = isset($_GET["post"]) ? sanitize_text_field(wp_unslash($_GET["post"])) : get_the_ID(); //phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
		if ($post_id) {
			// Retrieve the linked Form ID and Page ID (stored as "widgetid-pageid")
			$form_data_meta = get_post_meta($post_id, '_pdfcreator_formwidget', true);
			$ids = explode("-", $form_data_meta);
			// Ensure we have both a Widget ID and a Page ID
			if (isset($ids[0], $ids[1]) && !empty($ids[0])) {
				$elementor_data = get_post_meta($ids[1], '_elementor_data', true);
				// Elementor data is stored as a JSON string
				$page_elements = is_string($elementor_data) ? json_decode($elementor_data, true) : $elementor_data;
				if ($page_elements) {
					// Use recursion to find the specific Form widget by its ID
					$form_widget = $this->find_widget_by_id_recursive($page_elements, $ids[0]);
					if ($form_widget && isset($form_widget['settings']['form_fields'])) {
						foreach ($form_widget['settings']['form_fields'] as $field) {
							// Use field label if available, otherwise fallback to the custom ID
							$label = !empty($field["field_label"]) ? $field["field_label"] : $field["custom_id"];
							$inner_shortcode["field id='" . $field["custom_id"] . "'"] = $label;
						}
					}
				}
			}
		}
		// Fallback if no form is selected or no fields are found
		if (count($inner_shortcode) <= 1) {
			$inner_shortcode["https://pdf.add-ons.org/shortcode-not-showing-in-pdf-template/"] = __("Please select a form", "pdf-for-elementor-forms");
		}
		$shortcode["Elementor Form"] = $inner_shortcode;
		return $shortcode;
	}
	/**
	 * Recursively searches for an Elementor widget within the page data.
	 * * @param array  $elements  Array of Elementor sections/columns/widgets.
	 * @param string $target_id The ID of the widget we are looking for.
	 * @return array|null       The widget data if found, or null.
	 */
	private function find_widget_by_id_recursive($elements, $target_id)
	{
		foreach ($elements as $element) {
			// Check if this specific element is our target
			if (isset($element['id']) && $element['id'] === $target_id) {
				return $element;
			}
			// If the element contains child elements (sections/columns/widgets), dig deeper
			if (!empty($element['elements'])) {
				$found = $this->find_widget_by_id_recursive($element['elements'], $target_id);
				if ($found) {
					return $found;
				}
			}
		}
		return null;
	}
}
new Yeepdf_Creator_form_widget_Backend;
