<?php
/**
 * Module:      pay.sec.php
 * Description: This module dispays payment information based upon the competition-
                specific payment preferences.
 *
 */


if (TESTING) {
	if ((isset($_SESSION['prefsPaypalIPN'])) && ($_SESSION['prefsPaypalIPN'] == 1)) $paypal_env = $base_url."includes/process.inc.php?section=paypal&action=paypal";
	else $paypal_env = "https://www.sandbox.paypal.com/cgi-bin/webscr";
}

else {
	if ((isset($_SESSION['prefsPaypalIPN'])) && ($_SESSION['prefsPaypalIPN'] == 1)) $paypal_env = $base_url."includes/process.inc.php?section=paypal&action=paypal";
	else $paypal_env = "https://www.paypal.com/cgi-bin/webscr";
}

$bid = $_SESSION['user_id'];
include (DB.'entries.db.php');

$total_paid_entry_fees_user = total_fees_paid($_SESSION['contestEntryFee'], $_SESSION['contestEntryFee2'], $_SESSION['contestEntryFeeDiscount'], $_SESSION['contestEntryFeeDiscountNum'], $_SESSION['contestEntryCap'], $_SESSION['contestEntryFeePasswordNum'], $bid, $filter, $_SESSION['comp_id']);
$total_entry_fees_user = total_fees($_SESSION['contestEntryFee'], $_SESSION['contestEntryFee2'], $_SESSION['contestEntryFeeDiscount'], $_SESSION['contestEntryFeeDiscountNum'], $_SESSION['contestEntryCap'], $_SESSION['contestEntryFeePasswordNum'], $bid, $filter, $_SESSION['comp_id']);
$total_to_pay_user = $total_entry_fees_user - $total_paid_entry_fees_user;
$total_not_paid = total_not_paid_brewer($_SESSION['user_id']);
$unconfirmed = array_sum(entries_unconfirmed($_SESSION['user_id']));

$warning1 = "";
$warning2 = "";
$warning3 = "";
$any_cat_full = false;
$cat_full_entries = array();
$primary_page_info = "";
$header1_0 = "";
$header1_1 = "";
$page_info1 = "";
$header1_2 = "";
$page_info2 = "";
$header1_3 = "";
$page_info3 = "";
$header2_4 = "";
$page_info4 = "";
$header2_5 = "";
$page_info5 = "";
$page_info6 = "";
$header1_7 = "";
$page_info7 = "";
$return_entries = "";
$entries = "";

$header1_0 .= "<a name=\"pay-fees\"></a><h2>".$label_pay."</h2>";

$link_contacts = $base_url."#contact";

if ($disable_pay) {
	$primary_page_info .= sprintf("<p>%s, %s <a href=\"%s\">%s</a></p>",$_SESSION['brewerFirstName'],strtolower($pay_text_000),$link_contacts,$pay_text_001);
	echo $primary_page_info;
}

elseif ($comp_paid_entry_limit) {
	$primary_page_info .= sprintf("<p>%s <a href=\"%s\">%s</a></p>",$pay_text_034,$link_contacts,$pay_text_001);
	echo $primary_page_info;
}

// If payment options are not disabled...

else {

	// Build top of page info: total entry fees, list of unpaid entries, etc.
	$primary_page_info .= sprintf("<p class=\"lead\">%s, %s</p>",$_SESSION['brewerFirstName'],$pay_text_002);
	$primary_page_info .= "<p class=\"lead\"><small>";
	$primary_page_info .= sprintf("<span class=\"me-1 fa fa-fw fa-lg fa-money-bill text-success-emphasis\"></span> %s <strong class=\"text-success-emphasis\">%s</strong> %s.",$pay_text_003,$currency_symbol.number_format($_SESSION['contestEntryFee'],2),$pay_text_004);

	if ($_SESSION['contestEntryFeeDiscount'] == "Y") $primary_page_info .= sprintf(" %s %s %s %s. ",$currency_symbol.number_format($_SESSION['contestEntryFee2'], 2), $pay_text_005,addOrdinalNumberSuffix($_SESSION['contestEntryFeeDiscountNum']), strtolower($label_entry));
	if ($_SESSION['contestEntryCap'] > 0) $primary_page_info .= sprintf(" %s %s. ",$currency_symbol.number_format($_SESSION['contestEntryCap'], 2),$pay_text_006);
	$primary_page_info .= "</small></p>";
	if (($row_brewer['brewerDiscount'] == "Y") && (isset($_SESSION['contestEntryFeePasswordNum']))) {
		$primary_page_info .= sprintf("<p class=\"lead\"><small><span class=\"me-1 fa fa-fw fa-lg fa-tag text-primary-emphasis\"></span> %s <strong class=\"text-primary-emphasis\">%s</strong> %s.</small></p>",$pay_text_007,$currency_symbol.number_format($_SESSION['contestEntryFeePasswordNum'], 2),$pay_text_004);
	}
	$primary_page_info .= "<p class=\"lead\">";
	if ($total_to_pay_user == 0) $primary_page_info .= sprintf("<small><span class=\"me-1 fa fa-fw fa-lg fa-check-circle text-success-emphasis\"></span> %s <strong class=\"text-success-emphasis\">%s</strong>.",$pay_text_008,$currency_symbol.number_format($total_entry_fees_user,2));
	else $primary_page_info .= sprintf("<small><span class=\"me-2 fa fa-fw fa-lg fa-info-circle text-primary-emphasis\"></span>%s <strong class=\"text-primary-emphasis\">%s</strong>.",$pay_text_008,$currency_symbol.number_format($total_entry_fees_user,2));
	if ($total_to_pay_user == 0) $primary_page_info .= sprintf(" %s <strong class=\"text-success-emphasis\">%s</strong>",$pay_text_009,$currency_symbol.number_format($total_to_pay_user,2));
	else $primary_page_info .= sprintf(" %s <strong class=\"text-primary-emphasis\">%s</strong>",$pay_text_009,$currency_symbol.number_format($total_to_pay_user,2));
	if (($_SESSION['prefsTransFee'] == "Y") && ($total_to_pay_user > 0)) $primary_page_info .= "<strong><span class=\"text-primary-emphasis\">*</span></strong>";
	$primary_page_info .= ".</small></p>";

	if (($total_not_paid == 0) || ($total_to_pay_user == 0)) $primary_page_info .= sprintf("<p class=\"lead\"><small><span class=\"me-1 fa fa-fw fa-lg fa-check-circle text-success-emphasis\"></span> %s</p></small></p>",$pay_text_010);


	else {
		$primary_page_info .= "<p class=\"lead\"><small>";
		$primary_page_info .= sprintf("<i class=\"me-1 fa fa-fw fa-lg fa-exclamation-circle text-danger-emphasis\"></i>  %s <strong class=\" text-danger-emphasis\">%s %s ",$pay_text_011,$total_not_paid,$pay_text_012);
		if ($total_not_paid == "1") $primary_page_info .= sprintf("%s</strong>:",strtolower($label_entry)); else $primary_page_info .= sprintf("%s</strong>:",strtolower($label_entries));
		$primary_page_info .= "</small></p>";
		$primary_page_info .= "<div class=\"row row-cols-1 row-cols-md-2 g-3 ms-1 mb-2\">";
			foreach ($rows_log_confirmed as $row_log_confirmed) {
				if ($row_log_confirmed['brewPaid'] != "1") {
					$entry_name = html_entity_decode($row_log_confirmed['brewName'],ENT_QUOTES|ENT_XML1,"UTF-8");
    				$entry_name = htmlentities($entry_name,ENT_QUOTES|ENT_SUBSTITUTE|ENT_HTML5,"UTF-8");
					if ($_SESSION['style_set_no_numbering']) $style = $row_log_confirmed['brewStyle'];
					else $style = sprintf("%s%s &ndash; %s",$row_log_confirmed['brewCategory'],$row_log_confirmed['brewSubCategory'],$row_log_confirmed['brewStyle']);
					$entry_no = sprintf("%06s",$row_log_confirmed['id']);
					// Flag an unpaid entry whose category has hit its paid limit. The
					// payment total and PayPal button are unchanged (the fee math is
					// not touched) - this only warns the brewer, at the point of
					// payment, that this entry can't win a slot and should be deleted
					// before paying, matching the notice on the My Entries list.
					// Each unpaid entry is its own card, so a Delete action is tied
					// unambiguously to one entry (not a single trash under the whole list).
					// Only an at-limit entry gets a Delete button; the others are ones the
					// brewer means to pay for. Fee math is untouched - display + a delete link.
					$cat_full_note = "";
					$delete_footer = "";
					$card_border = "border-secondary-subtle";
					if ((function_exists('style_at_limit')) && (style_at_limit($row_log_confirmed['brewCategorySort'],$row_log_confirmed['brewSubCategory']))) {
						$any_cat_full = true;
						$cat_full_entries[] = $entry_no;
						$card_border = "border-danger-subtle";
						$cat_full_note = "<div class=\"mt-2 small text-danger-emphasis\"><i class=\"fa fa-sm fa-exclamation-triangle me-1\"></i>This category has reached its paid-entry limit. Please delete this entry before paying &mdash; if it does get processed for payment, it will be removed and your entry fee refunded.</div>";
						// Same delete action and eligibility as the My Entries trash control.
						$del_ok = ((($entry_window_open_calendar == 1) && ($row_log_confirmed['brewReceived'] == 0)) || (($entry_window_open_calendar != 1) && ($row_log_confirmed['brewReceived'] == 0) && (time() < $entry_edit_deadline)));
						if (($del_ok) && (!$judging_started)) {
							$del_url = $base_url."includes/process.inc.php?section=".$section."&amp;go=".$go."&amp;dbTable=".$brewing_db_table."&amp;action=delete&amp;id=".$row_log_confirmed['id'];
							$delete_footer = sprintf("<div class=\"card-footer text-center\" style=\"border:none; background-color:inherit;\"><a class=\"btn btn-sm btn-outline-danger hide-loader\" role=\"button\" data-confirm-title=\"%s\" data-confirm-cancel=\"%s\" data-confirm-proceed=\"%s\" href=\"%s\" data-confirm=\"%s %s? %s.\"><i class=\"fa fa-trash-can me-1\"></i>Delete this entry</a></div>",$label_please_confirm,$label_cancel,$label_delete,$del_url,$label_delete,$entry_name,$label_undone);
						}
					}
					$primary_page_info .= "<div class=\"col\">";
					$primary_page_info .= "<div class=\"card h-100 bg-light-subtle ".$card_border."\">";
					$primary_page_info .= "<div class=\"card-header bg-dark border-dark pt-3 pb-3\"><span class=\"text-white fs-5 fw-bolder\">".$entry_name."</span></div>";
					$primary_page_info .= "<div class=\"card-header bg-secondary-subtle pt-2 pb-2\"><span class=\"fs-6 fw-bold text-secondary-emphasis\">".$style."</span></div>";
					$primary_page_info .= "<div class=\"card-body\"><small><ul class=\"list-unstyled mb-0\">";
					$primary_page_info .= sprintf("<li><strong>%s:</strong> #%s</li>",$label_entry_number,$entry_no);
					$primary_page_info .= sprintf("<li><strong>%s:</strong> %s</li>",$label_paid,yes_no($row_log_confirmed['brewPaid'],$base_url,4));
					$primary_page_info .= "</ul></small>".$cat_full_note."</div>";
					$primary_page_info .= $delete_footer;
					$primary_page_info .= "</div></div>";
					$entries .= sprintf("%06s",$row_log_confirmed['id']).", ";
					$return_entries .= $row_log_confirmed['id']."-";
				}
			}
		$primary_page_info .= "</div>";
	}

	// Render-time gate: if any unpaid confirmed entry sits in a category that has
	// reached its paid-entry limit, hold payment and tell the brewer to delete that
	// entry first. The PayPal button below is disabled to match. The authoritative
	// stop is server-side in process_paypal.inc.php - a brewer could re-enable a
	// disabled button, but not bypass that check. Fee math is untouched.
	if ($any_cat_full) {
		$cat_full_list = implode(", #", $cat_full_entries);
		if (count($cat_full_entries) == 1) $warning3 .= sprintf("<div class=\"alert alert-danger\"><span class=\"fa fa-lg fa-exclamation-circle me-1\"></span> <strong>Payment is on hold.</strong> %s #%s is in a category that has reached its paid-entry limit. Please delete that %s before paying &mdash; a fee cannot secure a slot in a full category.</div>",$label_entry,$cat_full_list,strtolower($label_entry));
		else $warning3 .= sprintf("<div class=\"alert alert-danger\"><span class=\"fa fa-lg fa-exclamation-circle me-1\"></span> <strong>Payment is on hold.</strong> These %s are in a category that has reached its paid-entry limit: #%s. Please delete them before paying &mdash; a fee cannot secure a slot in a full category.</div>",strtolower($label_entries),$cat_full_list);
	}

	if ((isset($_SESSION['prefsPaypalIPN'])) && ($_SESSION['prefsPaypalIPN'] == 1))  $return = $base_url."index.php?section=list&msg=13";
	else $return = $base_url."index.php?section=list&msg=13&view=".rtrim($return_entries,'-');
	if (($total_to_pay_user > 0) && ($view == "default")) {

		// Cash Payment
		if ($_SESSION['prefsCash'] == "Y") {
			$header1_1 .= sprintf("<h3>%s</h3>",$label_cash);
			$page_info1 .= sprintf("<p>%s</p>",$pay_text_015);
		}

		if ($_SESSION['prefsCheck'] == "Y") {
			// Check Payment
			$header1_2 .= sprintf("<h3>%s</h3>",$label_check);
			$page_info2 .= sprintf("<p>%s <strong>%s</strong>.</p>",$pay_text_013,$_SESSION['prefsCheckPayee']);
		}

		if ($_SESSION['prefsPaypal'] == "Y")  {

			/**
			 * 1 August 2021
			 * PayPal fees were split. Checkout transaction rate is 3.49% + fixed fee.
			 * @see https://www.paypal.com/us/webapps/mpp/merchant-fees#statement-2
			 * 
			 * 23 June 2022
			 * Adjusted PayPal fixed fees by currency - the 0.49 flat fee used 
			 * previously wasn't accurate for all currencies accepted by PayPal.
			 * @see https://www.paypal.com/us/webapps/mpp/merchant-fees#fixed-fees-commercialtrans
			 * 
			 * Recalculated fees using a more accurate formula that better aligns 
			 * with PayPal's calculations. This way, comps who add merchant fees 
			 * will actually end up with the correct amount after those fees are 
			 * deducted from the paid total.
			 * @see https://github.com/geoffhumphrey/brewcompetitiononlineentry/issues/1317
			 * 
			 * 30 August 2026
			 * Each currency's own DOMESTIC PayPal commercial-transaction rate,
			 * verified directly against paypal.com/{cc}/webapps/mpp/merchant-fees
			 * for each currency's country. Previously this was two
			 * separate arrays (fixed fee per currency, but a single flat 3.49%
			 * percentage for everyone) built from PayPal's US page's "fixed fee by 
			 * currency received" table - the rate for a US merchant receiving a
			 * cross-border foreign-currency payment, not that currency's own
			 * domestic rate - so nearly every entry was wrong.
			 * T$ (TWD) and p. (RUB) keep their old fixed fee but default the
			 * percentage: PayPal's Taiwan page only publishes a cross-border rate,
			 * and PayPal has been suspended in Russia since March 2022 so the rate
			 * is moot either way. R (ZAR) has a confirmed percentage but no
			 * published fixed fee. tlira (TRY) and krw (KRW) are intentionally
			 * absent entirely - PayPal ceased all operations in Turkey in June
			 * 2016, and no verified domestic KRW rate could be found - both fall
			 * through to the default below.
			 */
			
			if ($_SESSION['prefsTransFee'] == "Y") {
				
				$pp_fees_arr = array(
					"$"        => array('fixed_fee' => 0.49,  'percentage' => 0.0349),
					"R$"       => array('fixed_fee' => 0.60,  'percentage' => 0.0479),
					"pound"    => array('fixed_fee' => 0.30,  'percentage' => 0.0290),
					"euro"     => array('fixed_fee' => 0.39,  'percentage' => 0.0299),
					"A$"       => array('fixed_fee' => 0.30,  'percentage' => 0.0290),
					"C$"       => array('fixed_fee' => 0.30,  'percentage' => 0.0290),
					"H$"       => array('fixed_fee' => 2.35,  'percentage' => 0.0390),
					"N$"       => array('fixed_fee' => 0.45,  'percentage' => 0.0340),
					"S$"       => array('fixed_fee' => 0.50,  'percentage' => 0.0390),
					"T$"       => array('fixed_fee' => 14.00, 'percentage' => 0.0349), // TWD: no verified domestic % published
					"Ft"       => array('fixed_fee' => 90.00, 'percentage' => 0.0340),
					"shekel"   => array('fixed_fee' => 1.20,  'percentage' => 0.0340),
					"yen"      => array('fixed_fee' => 40.00, 'percentage' => 0.0360),
					"nkr"      => array('fixed_fee' => 2.80,  'percentage' => 0.0340),
					"kr"       => array('fixed_fee' => 2.60,  'percentage' => 0.0340),
					"RM"       => array('fixed_fee' => 2.00,  'percentage' => 0.0390),
					"M$"       => array('fixed_fee' => 4.00,  'percentage' => 0.0395),
					"phpeso"   => array('fixed_fee' => 15.00, 'percentage' => 0.0340),
					"pol"      => array('fixed_fee' => 1.35,  'percentage' => 0.0290),
					"p."       => array('fixed_fee' => 39.00, 'percentage' => 0.0349), // RUB: PayPal suspended in Russia since Mar 2022
					"skr"      => array('fixed_fee' => 3.25,  'percentage' => 0.0340),
					"sfranc"   => array('fixed_fee' => 0.55,  'percentage' => 0.0340),
					"baht"     => array('fixed_fee' => 11.00, 'percentage' => 0.0390),
					"czkoruna" => array('fixed_fee' => 10.00, 'percentage' => 0.0340),
					"rupee"    => array('fixed_fee' => 3.00,  'percentage' => 0.0440),
					"R"        => array('fixed_fee' => 0,     'percentage' => 0.0340), // ZAR: no fixed fee published anywhere found
				);

				if ((isset($_SESSION['prefsCurrency'])) && (array_key_exists($_SESSION['prefsCurrency'],$pp_fees_arr))) {
					$pp_fixed_fee = $pp_fees_arr[$_SESSION['prefsCurrency']]['fixed_fee'];
					$pp_percentage = $pp_fees_arr[$_SESSION['prefsCurrency']]['percentage'];
				} else {
					$pp_fixed_fee = 0;
					$pp_percentage = 0.0349;
				}

				$payment_amount = (($total_to_pay_user + $pp_fixed_fee) / (1 - $pp_percentage));
				$fee = number_format($payment_amount - $total_to_pay_user, 2, '.', '');


			} else {
				$payment_amount = $total_to_pay_user;
			}

			// Online
			$header1_3 .= "<h3>PayPal</h3>";
			$header1_3 .= "<h4 class=\"text-primary-emphasis\"><i class=\"fa-brands fa-paypal me-2\"></i><i class=\"fa fa-credit-card me-2\"></i><i class=\"fa fa-money-check me-2\"></i><i class=\"fa-brands fa-cc-visa me-2\"></i><i class=\"fa-brands fa-cc-mastercard me-2\"></i><i class=\"fa-brands fa-cc-discover me-2\"></i><i class=\"fa-brands fa-cc-amex me-2\"></i></h4>";
			
			$page_info4 .= "<form role=\"form\" id=\"formfield\" name=\"PayPal\" action=\"".$paypal_env."\" method=\"post\">\n";
			$page_info4 .= "<input type=\"hidden\" name=\"action\" value=\"add_form\" />\n";
			$page_info4 .= "<input type=\"hidden\" name=\"cmd\" value=\"_xclick\">\n";
			$page_info4 .= sprintf("<input type=\"hidden\" name=\"business\" value=\"%s\">\n",$_SESSION['prefsPaypalAccount']);
			// brewerBreweryName, brewerLastName, brewerFirstName, and contestName are all
			// purify()-only (no sterilize()) - each needs h() here, or a literal " in any of
			// them breaks this hidden field's value="...".
			if ($_SESSION['prefsProEdition'] == 1) $page_info4 .= sprintf("<input type=\"hidden\" name=\"item_name\" value=\"%s - %s - %s\">\n",h($_SESSION['brewerBreweryName']),h(remove_accents($_SESSION['contestName'])),$paypal_response_text_009);
			else $page_info4 .= sprintf("<input type=\"hidden\" name=\"item_name\" value=\"%s, %s - %s - %s\">\n",h($_SESSION['brewerLastName']),h($_SESSION['brewerFirstName']),h(remove_accents($_SESSION['contestName'])),$paypal_response_text_009);
			$page_info4 .= sprintf("<input type=\"hidden\" name=\"amount\" value=\"%s\">\n",$payment_amount);
			$page_info4 .= sprintf("<input type=\"hidden\" name=\"currency_code\" value=\"%s\">\n",$currency_code);
			$page_info4 .= "<input type=\"hidden\" name=\"button_subtype\" value=\"services\">\n";
			$page_info4 .= "<input type=\"hidden\" name=\"no_note\" value=\"0\">\n";
			$page_info4 .= "<input type=\"hidden\" name=\"cn\" value=\"Add special instructions\">\n";
			$page_info4 .= "<input type=\"hidden\" name=\"no_shipping\" value=\"1\">\n";
			$page_info4 .= "<input type=\"hidden\" name=\"rm\" value=\"1\">\n";
			$page_info4 .= sprintf("<input type=\"hidden\" name=\"custom\" value=\"%s|%s\">\n",$_SESSION['user_id'],rtrim($return_entries, '-'));
			$page_info4 .= sprintf("<input type=\"hidden\" name=\"return\" value=\"%s\">\n",rtrim($return, '-'));
			$page_info4 .= sprintf("<input type=\"hidden\" name=\"cancel_return\" value=\"%s\">\n",$base_url."index.php?section=list&msg=14");
			if ((isset($_SESSION['prefsPaypalIPN'])) && ($_SESSION['prefsPaypalIPN'] == 1) && (TESTING)) $page_info4 .= "<input type=\"hidden\" name=\"test_ipn\" value=\"1\">\n";
			$page_info4 .= "<div class=\"row mb-3\">";
			$page_info4 .= "<div class=\"col-sm-12 col-md-4\">";
			$page_info4 .= "<div class=\"d-grid\">";
			$page_info4 .= "<input type=\"hidden\" name=\"bn\" value=\"PP-BuyNowBF:btn_paynowCC_LG.gif:NonHosted\">\n";
			if ($any_cat_full) $page_info4 .= "<button type=\"button\" class=\"btn btn-secondary\" disabled><i class=\"fa-brands fa-paypal me-2\"></i>".$label_pay_with_paypal."</button>\n";
			else $page_info4 .= "<button type=\"button\" name=\"btn\" id=\"submitBtn\" data-bs-toggle=\"modal\" data-bs-target=\"#confirm-submit\" class=\"btn btn-primary\"/><i class=\"fa-brands fa-paypal me-2\"></i>".$label_pay_with_paypal."</button>\n";
			$page_info4 .= "</div>";
			$page_info4 .= "</div>";
			$page_info4 .= "<div class=\"col-sm-12 col-md-8\">";
			if ($_SESSION['prefsTransFee'] == "Y") $page_info4 .= sprintf("<small><strong class=\"text-primary-emphasis\">*%s %s %s</strong></small>",$pay_text_019,$currency_symbol.$fee,$pay_text_020);
			$page_info4 .= "</div>";
			$page_info4 .= "</div>";
			$page_info4 .= "</form>\n";

		} // end if ($_SESSION['prefsPaypal'] == "Y")

	}

	if (($row_brewer['brewerDiscount'] != "Y") && ($_SESSION['contestEntryFeePassword'] != "") && ((($total_entry_fees_user > 0) && ($total_entry_fees_user != $total_paid_entry_fees_user)))) {
		$header1_7 .= sprintf("<a name=\"pay-verify\"></a><h3>%s</h3>",$label_fee_discount);
		$page_info7 .= sprintf("<p>%s</p>",$pay_text_023);
		$page_info7 .= sprintf("<form action=\"%sincludes/process.inc.php?action=check_discount&amp;dbTable=%s&amp;id=%s\" method=\"POST\" name=\"form1\" id=\"form1\">",$base_url,$brewer_db_table,$row_brewer['uid']);
		$page_info7 .= "<input type=\"hidden\" name=\"user_session_token\" value =\"";
		if (isset($_SESSION['user_session_token'])) $page_info7 .= $_SESSION['user_session_token'];
		$page_info7 .= "\">";
		$page_info7 .= "<div class=\"row\">";
		$page_info7 .= "<div class=\"col-sm-12 col-md-6\">";
		$page_info7 .= sprintf("<div class=\"mb-3\"><label for=\"brewerDiscount\" class=\"form-label sr-only\">%s</label><input class=\"form-control\" name=\"brewerDiscount\" type=\"text\" value=\"\" placeholder=\"\"></div>",$label_discount_code);
		$page_info7 .= "</div>";
		$page_info7 .= "<div class=\"col-sm-12 col-md-6\">";
		$page_info7 .= sprintf("<input type=\"submit\" class=\"btn btn-primary\" value=\"%s\">",$label_verify);
		$page_info7 .= "</div>";
		$page_info7 .= "</form>";
	}

	if (($_SESSION['prefsPayToPrint'] == "Y") && ($unconfirmed > 0)) $warning1 .= sprintf("<div class=\"alert alert-danger\"><span class=\"fa fa-lg fa-exclamation-circle\"></span> <strong>%s</strong></div>",$pay_text_026);

	/**
	 * --------------------------------------------------------------
	 * Display
	 * --------------------------------------------------------------
	 */

	if ($total_entry_fees_user > 0) {

		if (($_SESSION['prefsPayToPrint'] == "N") && (($totalRows_log - $totalRows_log_confirmed) > 0)) $warning2 .= sprintf("<div class=\"alert alert-warning\"><span class=\"fa fa-lg fa-exclamation-triangle\"></span> <strong>%s</strong> %s</div>",$pay_text_028,$pay_text_029);
		echo "<div class=\"row reveal-element\">";
		echo $header1_0;
		echo $warning1;
		echo $warning2;
		echo $warning3;
		echo $primary_page_info;
		echo "<div class=\"d-print-none\">";
		echo $header1_7;
		echo $page_info7;
		echo $header1_3;
		echo $page_info3;
		echo $header2_4;
		echo $page_info4;
		echo $header1_1;
		echo $page_info1;
		echo $header1_2;
		echo $page_info2;
		echo "</div>";
		
	} // end if ($total_entry_fees_user > 0)


} // end if payment options are not disabled
?>