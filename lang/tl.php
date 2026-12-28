<?php if (!defined('MIKHMON_ROOT')) { require_once __DIR__ . '/../bootstrap.php'; }

$langid="tl"; 
$langname = "Tagalog";
$language = "Language";
//translator REGO KIER MONGOSERA
$_about = "Tungkol";
$_action = "Gawa";
$_add = "mag add";
$_add_router = "Magadd ng Router";
$_add_user = "Mag-add ng users";
$_add_user_profile = "add Profile";
$_admin = "Admin";
$_admin_settings = "Admin Settings";
$_all = "Lahat";
$_auto_reload = "Kusang Karga";
$_bluetooth_ac = "magprint ng BT Access Code";
$_board_name = "Pangalan ng Board";
$_by_comment = "Komento ni";
$_cancel = "Cancel";
$_character = "Ugali";
$_close = "Sarado";
$_comment = "Komento";
$_confirm = "Patunayan";
$_connecting = "Kumukonekta";
$_cpu_load = "CPU Load";
$_currency = "Salapi";
$_dashboard = "Dashboard";
$_data_limit = "Limitasyon ng datos";
$_date ="petsa";
$_days = "araw";
$_delete_data = "Alisin ang datos";
$_delete = "Alisin";
$_dhcp_leases = "DHCP Leases";
$_dns_name = "Pangalan ng DNS";
$_edit = "Edit";
$_edit_user = "E-edit ang gumagamit";
$_end = "Tapos";
$_expired = "Ubos na";
$_expired_mode = "paraan ng ubos";
$_extend_expired_date = "Extend Expired Date";
$_format_file_name = "Pormat ng filename";
$_free_hdd = "Free HDD";
$_free_memory = "Free Memory";
$_generate_code = "Gawan ng code";
$_generate = "Gawan";
$_generate_user = "Gawan ng gumagamit";
$_grace_period = "Biyayang panahon";
$_help = "Tulong";
$_hosts = "Mga host";
$_hotspot_active = "Actibong Hotspot";
$_hotspot_cookies = "Mga Cookies";
$_hotspot_log = "Hotspot Log";
$_hotspot_name = "Hotspot Name";
$_hotspot_users = "Hotspot User";
$_hours = "Oras";
$_idle_timeout = "Idle Timeout";
$_income = "Kita";
$_interface = "Pangharap";
$_ip_bindings = "IP Bindings";
$_last_generate = "Huling nagawan";
$_list_logo = "Listahan ng Logo";
$_live_report = "Kasalukuyang pag-ulat";
$_loading = "Karga";
$_loading_interface = "Kumakarga ng harapan";
$_loading_theme = "Kumakarga ng Tema";
$_lock_user = "Kandadohin ang gumagamit";
$_log = "logs";
$_logout = "Lumabas";
$_messages = "Mensahe";
$_min = "min";
$_minutes = "minuto";
$_model = "Modelo";
$_name = "Pangalan";
$_no = "Hindi";
$_open = "Buksan";
$_package = "Package";
$_password = "Password";
$_please_login = "Pakiusap pumasok";
$_ppp_active = "Actibong PPP";
$_ppp_profiles = "PPP Profiles";
$_ppp_secrets = "Mga sekretong PPP";
$_prefix = "Panugpong";
$_price = "Presyo";
$_print_default = "Default";
$_print = "Magprint";
$_print_qr = "QR";
$_print_small = "Maliit";
$_processing = "Nagpoproseso...";
$_profile = "Profile";
$_qty = "Ilan";
$_quick_print = "Quick Print";
$_random = "Iba-iba";
$_readme = "Basahin ako";
$_reboot = "Gusto mo bang i reboot";
$_reduce_expired_date = "Reduce Expired Date";
$_remove = "Alisin";
$_report = "Ulat";
$_reset_start_date = "Reset Start Date";
$_resume = "Patuloy";
$_router_list = "Listahan ng Router";
$_save = "Sagipin";
$_search = "Hanapin";
$_sec = "sec";
$_seconds = "segundo";
$_selected = "Napili";
$_select_interface = "Piliin and harapan";
$_selling_price = "Selling Price";
$_selling_report = "Bentahang Ulat";
$_send_to_WA = "Send to WhatsApp";
$_session_name = "Pangalan ng Sesyon";
$_session = "Sesyon";
$_session_settings = "Sesyon Settings";
$_settings = "Settings";
$_share = "Ibahagi";
$_show_all = "Ipakita lahat";
$_shutdown = "Gusto mo bang patayin";
$_start = "Simula";
$_system_date_time = "Petsa & panahon ng systema";
$_system_off = "Patayin";
$_system_reboot = "Reboot";
$_system_scheduler = "Takdaan ng systema";
$_system = "Systema";
$_template_editor = "Template Editor";
$_theme = "Tema";
$_this_month = "Ngayong buwan";
$_time_limit = "Limitasyon ng panahon";
$_time = "Panahon";
$_today = "Ngayong araw";
$_total = "Kabuoan";
$_traffic_interface = "Trapiko Interface";
$_traffic_monitor = "Monitor ng Trapik";
$_traffic = "Trapik";
$_upload = "Upload";
$_upload_logo = "Upload Logo";
$_uptime = "Uptime";
$_uptime_user = "Uptime";
$_user_length = "Taas ng pangalan";
$_user_list = "Lists ng gumagamit";
$_user_log = "logs ng gumagamit";
$_user_mode = "User Mode";
$_user_name = "Pangalan";
$_user_pass = "Pangalan at Hudyat";
$_user_profile_list = "Profile List";
$_user_profile = "User Profile";
$_users = "Gumagamit";
$_user_user = "Username = Password";
$_validity = "Kabisaan";
$_voucher_code ="Code ng Voucher";
$_vouchers = "Mga Voucher";
$_yes = "Oo";





//details
$_format_time_limit = '
    Format '.$_time_limit.'.<br>
    [wdhm] Example : 30d = 30'.$_days.', 12h = 12'.$_hours.', 4w3d = 31'.$_days.'.
';
$_details_add_user = '
    '.$_add_user.' with '.$_time_limit.'.<br>
    Best '.$_time_limit.' < '.$_validity.'.
';

$_details_user_profile = '
'.$_expired_mode.' is the control for the hotspot user.<br>
Options : Remove, Notice, Remove & Record, Notice & Record.
<ul>
<li>Remove: Maaalis ang gumagamit kapag ay ubos na.</li>
<li>Notice: Hindi maaalis ang gumagamit at makakatanggap ng paalala pagkatapos itong maubos.</li>
<li>Record: Sagipin ang presyon ng bawat logib ng gumagamit. Para ma kwentahin ang lahat ng benta ng mga gumagamit ng hotspot.</li>
</ul>
</p>
        
        <p>'.$_lock_user.' : Isang device lang pwede gamitin ng gumagamit.</p>
';

$_format_validity = '
Format '.$_validity.'<br>
[wdhm] Example : 30d = 30'.$_days.', 12h = 12'.$_hours.', 30m = 30'.$_minutes.'<br>
5'.$_hours.' 30'.$_minutes.' = 5h30m';

$_format_ip_binding = '
    Pormat Upload/Download ng Pinakamataas ng Limitasyon<br>
    [k / M] kagaya ng : 512k, 1500k, 1M<br><br>
    Pormat '.$_validity.'<br>
    [d] Example: 30d = 30'.$_days.'.<br>
';

$_help_report = '
<ul>
<li>Pindutin ang CSV para ma download.</li>
<li>Para sa buwanang pag sala/Filter. Piliin and Araw at Buwan, pagkatapos ay pindutin ang Sala/Filter.<br>
	<img width="70%" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAATUAAAAsCAYAAAAEsS/jAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAAOlSURBVHhe7d09TtxAGMbxnCYSKOJDCggtqZIqHCRVpFwDiYJj0MARIq2i5QQUW6RH0CJST/x6bM/YM7Z38cfi1//iJ2F7PCvGfp+ZYQs+nH+7MACgBaEGQBVCDYAqhBoAVQg1AKoQagBUaQy1xdfv0fMA8F7VhtrBycLsH382Hz8dYgf2jxh74C2ioXZ4ujB7SVEdn33BjuQPKHYNmJtt6iEINdlyygrt+Ow8aIzxEGqA0ynUBMW0e4Qa4BBqChBqgEOoKUCoAQ6hpgChBjiEmgKEGuAQagoQaoBDqClAqAHOiKF2bZZP/8zLa+jhNtYem+oUardr8/J0by5j14AJGj3UggC7ujePBFsnhBrg7D7UhBTW69rc5MdZ0LnV3LNZXtlrN+vkeH3n3W/7fVxde+em7ffyj/e7W3Iu1lb0GmoNY2+vrc1y9eyue/deyvlSQN6Zh6SNe+bhat09N2nr9f3016yD51rtD3MwZD0MF2rpy5oVT7ByywohL5ZoAHrHCvz4+St4iHIu1lb0FmptY58HXjGp2JDJg6c51LK+vAkpbV+Epm0bXPf7Y1U5S0PWw4Ch1nSt+nKXZ+v0WmnlpoM/OzXNSqK3UIsojX0aat7KLeGvnIMQqjyrQKm/SNvK58lnaVqRY3ND1cPIoZbN3DmvWPyXW36uLZoJ82enpllJ9B9qNWPfU6il9xT9N4Ra6b2Qn8ufjfkYqh7G2X56BVW7rSkKUdrq2nr6ZEZqm5VEf6HWMvYdQ60Is2h/5ba5tE/pX9qW+sbcDFEP43xREFk5xIslKYZV0lbh1jMnM1LbrCS2eYhFSOTn/PFuG/tOoZY9M3+ltUGo2Tb2CwS2nvM2RD0ME2rpS+ud9wOuOPZm90w+60dDcma2eYjV8fVDqXXsW0LNtnfX05ArnlE1tOxx8/ZT2Pem9C0s0GD0UEuLpCR8WYttipCCqhRLqlqAM7ZVqCWC8W265o99W6hV7n9c3ZUnsjwkU9KPDTK7AqsLtdgKEKg3Yqj1TArE30bN2LahNjUSamw9sanJhpqsCGKz+hzpDjVZ4YereaDO9EIt+xscqzRHbahl21VWadjG9EINAbWhBrwBoaYAoQY4hJoChBrgEGoKEGqA0ynU3D8zjt+AcRBqgNMp1MTBycLsHfFf2neJUAOczqEmDk8X6Yot7wzj2k8mldh5AM1qQ03IVjR2HgDeq8ZQA4CpIdQAqEKoAVCFUAOgCqEGQBVCDYAiF+Y/bd3pxgv3MhEAAAAASUVORK5CYII=">
	</li>
	<li>Para sa pag Sala base sa '.$_prefix.', lagyan ng '.$_prefix.' sa lagayan ng hanapan, pagkatapos any pindutin anf Sala/Filter</li>
	<li>I-filter batay sa mga komento, punan ang !!Magkomento sa hanay ng Paghahanap, pagkatapos ay i-click ang filter. O i-click ang isa sa mga komento. (Mikhmon Online).</li>
	<li>Inirerekomenda rin na alisin ang bentahan ulat pagkatapos ma download ang CSV report.</li>
	</ul>
';

$_delete_report = '
<ul>
		        <li>Ang pag alis sa bentahang ulat ay makakdulot ng pag-alis rin ng logs ng gumagamit. </li>
		        <li>Inirerekomenda rin na i download muna ang '.$_user_log.' . </li>
		      </ul>
';