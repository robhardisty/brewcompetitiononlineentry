<?php

// PayPal settings
// The payee address must come from the competition's own configured setting, never from the
// submitted form, otherwise a tampered request could redirect payment to an attacker's account.
$paypal_email = $_SESSION['prefsPaypalAccount'];
$return_url = $_POST['return'];
$cancel_url = $_POST['cancel_return'];

if ((TESTING) || (DEBUG)) $paypal_url = "https://www.sandbox.paypal.com/cgi-bin/webscr";
else $paypal_url = "https://www.paypal.com/cgi-bin/webscr";

$item_name = sterilize($_POST['item_name']);
$item_amount = sterilize($_POST['amount']);

// ------------------------------- Category-full precheck --------------------------------------
// Before sending the brewer to PayPal, make sure none of the entries being paid for sits in a
// category that has already reached its paid-entry limit. Under IPN the payment would be marked
// paid (by ppv.php) and then have to be manually refunded; stop it here instead and bounce the
// brewer back to delete the full-category entry. This is the authoritative check behind the
// disabled "Pay with PayPal" button on the pay page - a brewer could re-enable that button but
// cannot bypass this. $_POST['custom'] is "user_id|id1-id2-id3" (the entries being paid for).
if ((function_exists('style_at_limit')) && (isset($_POST['custom']))) {
	$precheck_parts = explode("|", sterilize($_POST['custom']));
	if (isset($precheck_parts[1])) {
		if (strpos($precheck_parts[1], "-")) $precheck_ids = explode("-", $precheck_parts[1]);
		else $precheck_ids = array($precheck_parts[1]);
		foreach ($precheck_ids as $precheck_id) {
			$precheck_id = (int)$precheck_id;
			if (empty($precheck_id)) continue;
			$db_conn->where('id', $precheck_id);
			$row_precheck = $db_conn->getOne($prefix."brewing", "brewCategorySort,brewSubCategory");
			if (($row_precheck) && (style_at_limit($row_precheck['brewCategorySort'],$row_precheck['brewSubCategory']))) {
				$redirect_go_to = sprintf("Location: %s", $base_url."index.php?section=list&msg=21");
				return;
			}
		}
	}
}

// ---------------------------- Check if paypal request or response  ---------------------------

// Request payment

$query_string = "";

// Append PayPal account to querystring
$query_string .= "?business=".urlencode($paypal_email)."&";

// Loop for posted values and append to querystring
foreach($_POST as $key => $value){
	if (($key != "cancel_return") && ($key != "return") && ($key != "business")) {
		$value = urlencode(stripslashes($value));
		$query_string .= "$key=$value&";
	}
}

// Append paypal return addresses
$query_string .= "return=".urlencode(stripslashes($return_url));
$query_string .= "&cancel_return=".urlencode(stripslashes($cancel_url));

// Redirect to PayPal IPN
$redirect_go_to = sprintf('location:%s%s',$paypal_url,$query_string);

?>
