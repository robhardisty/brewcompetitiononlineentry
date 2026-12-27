<?php

ob_start();
require('../paths.php');
require(CONFIG.'bootstrap.php');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

/**
 * consensus.ajax.php
 * ----------------------------------------------------------------------------
 * Judge-scoped writes for the Lead-Judge consensus workflow.
 *
 * Writes the OFFICIAL judging_scores.scoreEntry / scoreMiniBOS for an entry,
 * and the per-table judging_tables.tableMiniBosDone flag. Unlike the admin
 * save.ajax.php judging_scores path (userLevel <= 1, arbitrary entry id), this
 * endpoint accepts userLevel 2 judges but authorizes EVERY write server-side:
 *
 *   - scoreEntry / scoreMiniBOS : only the Lead Judge of the entry's own flight,
 *                                 or the Head Judge of the entry's table.
 *   - tableMiniBosDone          : only the Head Judge of that table.
 *
 * The entry's table/flight are derived from the entry (judging_flights) via the
 * authority helpers in common.lib.php - never trusted from the request.
 *
 * Request: GET action=consensus, go=scoreEntry|scoreMiniBOS|tableMiniBosDone,
 *          id=<entry id | table id>; value in POST body as "<go>=<value>".
 * ----------------------------------------------------------------------------
 */

$return_json = array();
$status = 0;      // 0 = not processed / denied, 1 = success, 9 = session expired
$error_type = 0;  // 0 none, 1 invalid input, 3 SQL error, 4 not authorized
$input = "";

$session_active = FALSE;
if ((isset($_SESSION['session_set_'.$prefix_session])) && (isset($_SESSION['loginUsername']))) $session_active = TRUE;

// CSRF: require a same-origin Referer (mirrors save.ajax.php).
$referrer_ok = (isset($_SERVER['HTTP_REFERER'])) && (parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) === $_SERVER['SERVER_NAME']);

if (($session_active) && ($_SESSION['userLevel'] <= 2) && ($referrer_ok)) {

	$uid = $_SESSION['user_id'];

	/**
	 * Consensus score / Mini-BoS flag on an ENTRY.
	 */
	if (($action == "consensus") && (($go == "scoreEntry") || ($go == "scoreMiniBOS"))) {

		$eid = $id;
		$auth = judge_consensus_authority($uid, $eid);

		if (($auth !== FALSE) && ($auth['authorized'])) {

			// Parse + validate the posted value.
			$raw = isset($_POST[$go]) ? sterilize($_POST[$go]) : "";

			if ($go == "scoreMiniBOS") {
				$value = ($raw == "1") ? 1 : 0;   // strictly 0/1
				$input = (string) $value;
			}
			else { // scoreEntry - a BJCP consensus score, 0-50
				if (($raw === "") || (!is_numeric($raw))) $value = NULL;
				else {
					$value = (float) $raw;
					if ($value < 0) $value = 0;
					if ($value > 50) $value = 50;
				}
				$input = ($value === NULL) ? "" : (string) $value;
			}

			// Range check: a consensus score must sit between the two judges' own
			// totals (inclusive). Each judge scores independently; the agreed
			// consensus should fall within the lowest and highest of their
			// component totals. Enforced only once at least two judges have scored
			// this entry (with fewer, there's no range to bound). Clearing the
			// field (NULL) is always allowed.
			if (($go == "scoreEntry") && ($value !== NULL)) {
				$db_conn->where('eid', $eid);
				$judge_rows = $db_conn->get($prefix."evaluation", null, "evalAromaScore,evalAppearanceScore,evalFlavorScore,evalMouthfeelScore,evalOverallScore");
				$judge_totals = array();
				if (is_array($judge_rows)) {
					foreach ($judge_rows as $jr) {
						$judge_totals[] = (int)$jr['evalAromaScore'] + (int)$jr['evalAppearanceScore'] + (int)$jr['evalFlavorScore'] + (int)$jr['evalMouthfeelScore'] + (int)$jr['evalOverallScore'];
					}
				}
				if (count($judge_totals) >= 2) {
					$range_lo = min($judge_totals);
					$range_hi = max($judge_totals);
					if (($value < $range_lo) || ($value > $range_hi)) {
						$error_type = 5; // consensus outside the judges' score range
						$input = $range_lo."-".$range_hi; // report the valid range
					}
				}
			}

			// Upsert the official score row for this entry (only if validation passed).
			if ($error_type === 0) {

			$db_conn->where('eid', $eid);
			$existing = $db_conn->getOne($prefix."judging_scores", "id");

			if ($existing) {
				$db_conn->where('id', $existing['id']);
				if ($db_conn->update($prefix."judging_scores", array($go => $value))) $status = 1;
				else $error_type = 3;
			}
			else {
				// Creating the row needs its relational bits. bid = the entering
				// judge's uid (per spec); scoreTable from the derived table;
				// scoreType from the entry's own brewing row.
				$db_conn->where('id', $eid);
				$row_brew = $db_conn->getOne($prefix."brewing", "brewStyleType");
				$score_type = (!empty($row_brew['brewStyleType'])) ? $row_brew['brewStyleType'] : NULL;

				$data = array(
					'eid' => $eid,
					'bid' => $uid,
					'scoreTable' => $auth['table'],
					'scoreType' => $score_type,
					$go => $value
				);
				if ($db_conn->insert($prefix."judging_scores", $data)) $status = 1;
				else $error_type = 3;
			}

			} // end if validation passed

		}
		else $error_type = 4; // not authorized (or entry not flighted)

	}

	/**
	 * Mini-BoS "Done" flag on a TABLE (Head Judge only).
	 */
	elseif (($action == "consensus") && ($go == "tableMiniBosDone")) {

		$tid = $id;

		if (judge_table_done_authority($uid, $tid)) {

			$raw = isset($_POST[$go]) ? sterilize($_POST[$go]) : "";
			$value = ($raw == "1") ? 1 : 0;
			$input = (string) $value;

			// Closing (value 1) is blocked while the table has unresolved scoring
			// flags (a judge-score gap over the comp limit, or a consensus out of
			// range). Reopening (value 0) is always allowed.
			if (($value == 1) && (table_has_scoring_flags($tid))) {
				$error_type = 5; // unresolved scoring flags at this table
			}
			else {
				$db_conn->where('id', $tid);
				if ($db_conn->update($prefix."judging_tables", array('tableMiniBosDone' => $value))) $status = 1;
				else $error_type = 3;
			}

		}
		else $error_type = 4; // not the Head Judge of this table

	}

}

if (!$session_active) $status = 9;

$return_json = array(
	"status" => "$status",
	"input" => "$input",
	"id" => $id,
	"error_type" => "$error_type"
);

echo json_encode($return_json);

?>
