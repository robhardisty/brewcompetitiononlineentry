<?php
/**
 ************************************** 
 * Judging Dashboard (for Judges Only)
 * Code is executed in the the entry
 * loop for each table.
 **************************************
 */

$user_submitted_eval = user_submitted_eval($_SESSION['user_id'],$row_entries['id']);
if ((!empty($score_entry_data[3])) || (!empty($score_entry_data[4]))) $score_previous = TRUE;
elseif (is_array($user_submitted_eval)) $score_previous = TRUE;

if (TESTING) {

	$db_conn->where ("brewStyleGroup", $row_entries['brewCategorySort']);
	$db_conn->where ("brewStyleNum", $row_entries['brewSubCategory']);
	if ($_SESSION['prefsStyleSet'] == "BJCP2025") $db_conn->where ("brewStyleVersion = ? OR brewStyleVersion = ?", array("BJCP2025","BJCP2021"));
	elseif ($_SESSION['prefsStyleSet'] == "BJCP2026") $db_conn->where ("brewStyleVersion = ? OR brewStyleVersion = ? OR brewStyleVersion = ?", array("BJCP2026","BJCP2025","BJCP2021"));
	elseif ($_SESSION['prefsStyleSet'] == "AABC2025") $db_conn->where ("brewStyleVersion = ? OR brewStyleVersion = ?", array("AABC2025","AABC2022"));
	else $db_conn->where ("brewStyleVersion", $_SESSION['prefsStyleSet']);
	$row_style = $db_conn->getOne ($prefix."styles", null, "brewStyleType");
	
	$add_link_full = $base_url."index.php?section=evaluation&amp;go=scoresheet&amp;action=add&amp;filter=".$tbl_id."&amp;sort=1&amp;id=".$row_entries['id'];
	$add_link_checklist = $base_url."index.php?section=evaluation&amp;go=scoresheet&amp;action=add&amp;filter=".$tbl_id."&amp;sort=2&amp;id=".$row_entries['id'];
	$add_link_structured = $base_url."index.php?section=evaluation&amp;go=scoresheet&amp;action=add&amp;filter=".$tbl_id."&amp;sort=3&amp;id=".$row_entries['id'];
	$add_link_nw_cider = $base_url."index.php?section=evaluation&amp;go=scoresheet&amp;action=add&amp;filter=".$tbl_id."&amp;sort=4&amp;id=".$row_entries['id'];
}

	
$eval_place = "";
$eval_places = array();
$consensus_reference_scores = array();

foreach ($eval_scores as $key => $value) {
	
	if ($value['eid'] == $row_entries['id']) {
		
		$count_evals += 1;
		$entries_evaluated[] = $value['eid'];
		$assigned_score[] = $value['consensus_score'];
		if (!empty($value['place'])) $eval_places[] = $value['place'];

		$score = $value['judge_score'];
		if (!empty($score)) $judge_score[] = $score;

		// Reference for the Lead/Head Judge entering the consensus: each judge's
		// own component-total score for this entry (same number the score-spread
		// check above uses), labelled with the judge. Shown beside the consensus
		// field so both individual scores are in front of them as they decide.
		if (!empty($score)) $consensus_reference_scores[] = array(
			"judge" => $value['judge_id'],
			"score" => $score
		);

	}

}

if (!empty($judge_score)) {

	$max_score = max($judge_score);
	$min_score = min($judge_score);

	if (($max_score - $min_score) > $_SESSION['jPrefsScoreDispMax']) {
		$notes .= "<div class=\"text-danger mb-1 scoring-flag\"><strong>".$evaluation_info_036."</strong></div>";
		$table_has_blocking_flags = TRUE; // gates "Mini-BoS Done" (see eval_dashboard)
	}

}

if ((!empty($assigned_score)) && (count($assigned_score) > 1)) {
	
	// Both judges have scored this entry - confirm completion. We no longer
	// compare the two totals for a "match": the single consensus score is the
	// Lead Judge's responsibility, entered separately in the field below.
	$notes .= "<div class=\"text-success mb-1\">".$evaluation_info_026."</div>";
}

if (!$queued) {
	
	// Check if the user is assigned to this flight
	$user_flight_assignment = user_flight_assignment($_SESSION['user_id'],$tbl_id);
	$entry_flight_assignment = entry_flight_assignment($row_entries['id'],$tbl_id);

	if ($user_flight_assignment == $entry_flight_assignment) $user_flight = TRUE;
	else $user_flight = FALSE;

	$flight_entries_count += 1;
	
	// If not, "disable" the Add button and add on-the-fly accordion
	if ($user_flight) {
		$user_flight_entries_count += 1;
	} 
	else {
		$add_disabled = TRUE;
	}
	
}

if ($score_previous) {
	
	if (!empty($user_submitted_eval['evalFinalScore'])) $notes .= $evaluation_info_004." ";
	if (empty($score_entry_data[3])) $notes .= $evaluation_info_003." ";
	
	// If so, display the edit and view buttons.
	if (is_array($user_submitted_eval)) {
		// if ($queued) $user_flight_entries_count += 1;
		$scored_by_user = TRUE;
		$add_disabled = FALSE;
		$user_flight_scored_entries_count += 1;
		$score = $user_submitted_eval['evalAromaScore'] + $user_submitted_eval['evalAppearanceScore'] + $user_submitted_eval['evalFlavorScore'] + $user_submitted_eval['evalMouthfeelScore'] + $user_submitted_eval['evalOverallScore']; 
	}
	
}

// Mini BOS. The per-judge Mini-BoS indicator was removed from the scoresheet - the
// flight Lead Judge now sets the single official Mini-BoS flag here on the dashboard
// (judging_scores.scoreMiniBOS, which drives the radios below via $mbos_checked_*).
// So the old "not all judges agreed" cross-check no longer applies. These two stay
// as empty strings because the Mini-BoS label/radios still concatenate them.
$mini_bos_alert_css = "";
$mini_bos_alert_icon = "";

// $score_previous_other means this entry has at least one other judge's evaluation,
// and is used throughout the rest of this include - still set it here.
foreach ($eval_scores as $key => $value) {
	if ($value['eid'] == $row_entries['id']) {
		$score_previous_other = TRUE;
	}
}

// Head Judge sees the full table; a flight Lead Judge (Traditional mode)
// sees only entries in their own flight. Both get the Mini-BoS control
// below so the flight's Lead Judge can advance entries without every judge
// opening each scoresheet. The Place dropdown stays Head-Judge-only - flight
// leads advance entries to the mini-BOS, they don't award places.
$is_head_judge = (strpos($row_table_assignments['assignRoles'], "HJ") !== false);
// Traditional: the Lead Judge of this entry's own flight. Queued: no real
// flights, so an LJ leads the entries their pair co-judged - scope by "this
// judge evaluated this entry" (mirrors judge_consensus_authority's server rule).
$holds_lj = (strpos($row_table_assignments['assignRoles'], "LJ") !== false);
if ($queued) $is_flight_lead = (($holds_lj) && (is_array($user_submitted_eval)));
else $is_flight_lead = ((isset($user_flight)) && ($user_flight) && ($holds_lj));

// Consensus workflow: the entry's current OFFICIAL values (judging_scores),
// used to pre-fill the consensus-score field and the Mini-BoS radio state.
$consensus_data = explode("^", score_entry_data($row_entries['id']));
$consensus_score = (isset($consensus_data[3])) ? $consensus_data[3] : "";
$consensus_minibos = ((isset($consensus_data[5])) && ($consensus_data[5] == "1")) ? "1" : "0";
$mbos_checked_yes = ($consensus_minibos == "1") ? "checked" : "";
$mbos_checked_no  = ($consensus_minibos == "1") ? "" : "checked";

// Integrity flag: a consensus score is validated against the judges' totals when
// the Lead Judge enters it, but a judge can edit their own score afterwards and
// push the stored consensus outside that range. We don't block the edit; instead
// we warn here (non-blocking) so the Lead Judge re-confirms the consensus. Only
// when a consensus exists and at least two judges have scored this entry.
if (($consensus_score !== "") && (is_numeric($consensus_score)) && (count($judge_score) >= 2)) {
	$cs_val = (float) $consensus_score;
	$cs_lo  = min($judge_score);
	$cs_hi  = max($judge_score);
	if (($cs_val < $cs_lo) || ($cs_val > $cs_hi)) {
		$notes .= "<div id=\"consensus-flag-".$row_entries['id']."\" class=\"text-danger mb-1 scoring-flag\"><strong><i class=\"fa fa-exclamation-triangle\"></i> Consensus score ".intval($cs_val)." is outside the judges' scores (".intval($cs_lo)."&ndash;".intval($cs_hi)."). Please re-confirm.</strong></div>";
		$table_has_blocking_flags = TRUE; // gates "Mini-BoS Done" (see eval_dashboard)
	}
}

if (($judging_open) && (($is_head_judge) || ($is_flight_lead))) {

	if ($score_previous_other) {

		if ((!empty($eval_places)) && (count(array_unique($eval_places)) === 1)) $eval_place = $eval_places[0];

		// save_column('".$ajax_url."','evalPlace','evaluation','".$row_entries['id']."','','','','','eval-place-ajax-".$row_entries['id']."');
		// select_place_multi('".$base_url."','evalPlace','evaluation','".$row_entries['id']."','eval-place-choose-".$tbl_id."','','','','eval-place-ajax-".$row_entries['id']."');

		// Place awarding is a Head Judge responsibility only.
		if ($is_head_judge) {

		$actions .= "<div class=\"row\">";
		$actions .= "<div class=\"col col-lg-5 col-md-7 col-sm-12\">";
		$actions .= $label_place_awarded;
		$actions .= "</div>";
		$actions .= "<div class=\"col col-lg-7 col-md-5 col-sm-12\">";
		$actions .= "<div style=\"margin-bottom:5px;\" id=\"eval-place-ajax-".$row_entries['id']."-evalPlace-form-group\">";
		if ($_SESSION['prefsWinnerMethod'] == "0") {
	        $actions .= "<select class=\"form-select form-select-sm form-control-sm eval-place-choose-".$tbl_id."\" id=\"eval-place-ajax-".$row_entries['id']."\" name=\"evalPlace".$row_entries['id']."\" title=\"".$label_place_awarded."\" data-width=\"100%\" onchange=\"select_place_multi('".$ajax_url."','evalPlace','evaluation','".$row_entries['id']."','eval-place-choose-".$tbl_id."','','','','eval-place-ajax-".$row_entries['id']."')\">";
	    } else {
	    	$actions .= "<select class=\"form-select form-select-sm form-control-sm bootstrap-select eval-place-choose-".$tbl_id."\" id=\"eval-place-ajax-".$row_entries['id']."\" name=\"evalPlace".$row_entries['id']."\" title=\"".$label_place_awarded."\" data-width=\"100%\" onchange=\"save_column('".$ajax_url."','evalPlace','evaluation','".$row_entries['id']."','eval-place-choose-".$tbl_id."','','','','eval-place-ajax-".$row_entries['id']."')\">";
	    }
        $actions .= "<option value=\"\"";
    	if (($eval_place == "") || ($eval_place == "0")) $actions .= " SELECTED";
    	$actions .= ">".$label_none."</option>";
    	$actions .= "<option value=\"1\"";
        if ($eval_place == "1") $actions .= " SELECTED";
        $actions .= ">1st</option>";
        $actions .= "<option value=\"2\"";
        if ($eval_place == "2") $actions .= " SELECTED";
        $actions .= ">2nd</option>";
        $actions .= "<option value=\"3\"";
        if ($eval_place == "3") $actions .= " SELECTED";
        $actions .= ">3rd</option>";
        $actions .= "<option value=\"4\"";
        if ($eval_place == "4") $actions .= " SELECTED";
        $actions .= ">4th</option>";
        $actions .= "<option value=\"5\"";
        if ($eval_place == "5") $actions .= " SELECTED";
        $actions .= ">".$label_honorable_mention."</option>";
        $actions .= "</select>";
        $actions .= "<section class=\"mt-2 mb-2\">";
        $actions .= "<span class=\"me-2\" id=\"eval-place-ajax-".$row_entries['id']."-evalPlace-status\"></span>";
		$actions .= "<span id=\"eval-place-ajax-".$row_entries['id']."-evalPlace-status-msg\"></span>";
		$actions .= "</section>";
        $actions .= "</div>";
		$actions .= "</div>";
		$actions .= "</div>";

		} // end if ($is_head_judge) - Place dropdown

		// Reference: each judge's own score for this entry, so the Lead/Head Judge
		// can see both individual numbers while entering the one consensus score.
		if (!empty($consensus_reference_scores)) {
			$ref_bits = array();
			foreach ($consensus_reference_scores as $ref) {
				if ((!empty($ref['judge'])) && ($ref['judge'] == $_SESSION['user_id'])) $ref_judge = "You";
				elseif (!empty($ref['judge'])) $ref_judge = judge_display_name($ref['judge']);
				else $ref_judge = $label_judge;
				$ref_bits[] = "<span class=\"text-nowrap\">".htmlspecialchars($ref_judge, ENT_QUOTES, 'UTF-8').": <strong>".intval($ref['score'])."</strong></span>";
			}
			$actions .= "<div class=\"row mb-1\">";
			$actions .= "<div class=\"col col-lg-5 col-md-7 col-sm-12 small text-muted\">".$label_judge_score."</div>";
			$actions .= "<div class=\"col col-lg-7 col-md-5 col-sm-12 small\">".implode(" &middot; ", $ref_bits)."</div>";
			$actions .= "</div>";
		}

		// Consensus score (Lead Judge / Head Judge) - the official final score the
		// entrant sees. Written straight to judging_scores via the secure endpoint.
		$actions .= "<div class=\"row mb-2\">";
		$actions .= "<div class=\"col col-lg-5 col-md-7 col-sm-12\">Consensus Score</div>";
		$actions .= "<div class=\"col col-lg-7 col-md-5 col-sm-12\">";
		$actions .= "<div style=\"margin-bottom:5px;\" id=\"consensus-score-".$row_entries['id']."-scoreEntry-form-group\">";
		$actions .= "<input type=\"number\" min=\"0\" max=\"50\" step=\"1\" class=\"form-control form-control-sm\" style=\"max-width:110px;display:inline-block;\" id=\"consensus-score-".$row_entries['id']."\" data-table=\"".$tbl_id."\" value=\"".$consensus_score."\" onchange=\"save_consensus('".$ajax_url."','scoreEntry','".$row_entries['id']."',this.value,'consensus-score-".$row_entries['id']."')\">";
		$actions .= "<span class=\"ms-2\" id=\"consensus-score-".$row_entries['id']."-scoreEntry-status\"></span>";
		$actions .= "<span id=\"consensus-score-".$row_entries['id']."-scoreEntry-status-msg\"></span>";
		$actions .= "</div>";
		$actions .= "</div>";
		$actions .= "</div>";

		// Mini-BOS
		$actions .= "<div class=\"row mb-3\">";
		
		$actions .= "<div class=\"col col-lg-5 col-md-7 col-sm-12 ".$mini_bos_alert_css."\">";
		$actions .= $label_mini_bos;
		$actions .= "</div>";
		
		$actions .= "<div class=\"col col-lg-7 col-md-5 col-sm-12\">";
		$actions .= "<div class=\"form-check form-check-inline\">";
		$actions .= "<input class=\"form-check-input\" type=\"radio\" name=\"scoreMiniBOS".$row_entries['id']."\" value=\"1\" onclick=\"save_consensus('".$ajax_url."','scoreMiniBOS','".$row_entries['id']."','1','eval-mbos-ajax-".$row_entries['id']."')\" ".$mbos_checked_yes.">";
		$actions .= "<label class=\"form-check-label ".$mini_bos_alert_css."\">".$label_yes."</label>";
		$actions .= "</div>"; // end form-check-inline
		$actions .= "<div class=\"form-check form-check-inline\">";
		$actions .= "<input class=\"form-check-input\" type=\"radio\" name=\"scoreMiniBOS".$row_entries['id']."\" value=\"0\" onclick=\"save_consensus('".$ajax_url."','scoreMiniBOS','".$row_entries['id']."','0','eval-mbos-ajax-".$row_entries['id']."')\" ".$mbos_checked_no.">";
		$actions .= "<label class=\"radio-inline ".$mini_bos_alert_css."\">".$label_no."</label>";
		$actions .= "</div>"; // end form-check-inline
		$actions .= "<div class=\"mb-1\">";
		$actions .= "<span id=\"eval-mbos-ajax-".$row_entries['id']."-scoreMiniBOS-status\"></span> ";
		$actions .= "<span id=\"eval-mbos-ajax-".$row_entries['id']."-scoreMiniBOS-status-msg\"></span> ";
		$actions .= "</div>";
		$actions .= "</div>"; // end coluumn

		$actions .= "</div>"; // end row

	}

}

if (!$score_previous_other) {
	$notes .= "<div class=\"mb-2\">";
	$notes .= $evaluation_info_016;
	if ((strpos($row_table_assignments['assignRoles'], "HJ") !== false) && ((!$judging_open) || ((!empty($table_location[1])) && (time() > $table_location[1])))) $notes .= " ".$evaluation_info_030;
	$notes .= "</div>";
}

if (($add_disabled) && ($judging_open)) {
	
	if (!$disable_add_edit) {
		$actions .= "<div class=\"d-grid mb-2\">";
		$actions .= "<a class=\"btn btn-block btn-sm btn-outline-primary\" role=\"button\" href=\"#add-collapse-".$row_entries['id']."\" data-bs-toggle=\"collapse\" aria-expanded=\"false\" aria-controls=\"add-collapse-".$row_entries['id']."\">".$label_add."</a>";
		$actions .= "</div>";
		$actions .= "<div class=\"collapse\" id=\"add-collapse-".$row_entries['id']."\">";
		$actions .= "<small>";
		$actions .= sprintf("<span class=\"text-center\"><strong class=\"text-primary\">%s</strong> %s</span>",ucfirst(strtolower($label_sure)),$evaluation_info_005);

		if (TESTING) {

			$actions .= "<p style=\"margin-top: 3px;\">Choose a scoresheet (demo mode only - Admins choose the official scoresheet for the competition):</p>";
			$actions .= "<div class=\"mt-2\">";
			$actions .= "<div class=\"d-grid mb-1\">";
			$actions .= "<a class=\"btn btn-sm btn-secondary\" href=\"".$add_link_full."\">Classic</a>";
			$actions .= "</div>";
			
			if ($row_style['brewStyleType'] <= 3) {
				$actions .= "<div class=\"d-grid mb-1\">";
				$actions .= "<a class=\"btn btn-sm btn-secondary\" href=\"".$add_link_structured."\">Structured</a>";
				$actions .= "</div>";
			}

			$actions .= "</div>";

			if (($row_style['brewStyleType'] == 1) || ($row_style['brewStyleType'] == 2)) {

				if ($row_style['brewStyleType'] == 1) {
					$actions .= "<div class=\"d-grid mb-1\">";
					$actions .= "<a class=\"btn btn-sm btn-secondary\" href=\"".$add_link_checklist."\">Checklist</a>";
					$actions .= "</div>";
				}

				if ($row_style['brewStyleType'] == 2) {
					
					$actions .= "<div class=\"d-grid mb-1\">";
					$actions .= "<a class=\"btn btn-sm btn-secondary\" href=\"".$add_link_nw_cider."\">NW Cider</a>";
					$actions .= "</div>";
				}


			}
			
			$actions .= "</div>"; // end collapse
		}

		else {
			$actions .= "<div class=\"d-grid mb-1 mt-2\">";
			$actions .= "<a class=\"btn btn-block btn-sm btn-success\" href=\"".$add_link."\">".$label_yes."</a>";
			$actions .= "</div>";
		}

		$actions .= "</small>";
		$actions .= "</div>";
	}
}

elseif ($scored_by_user) {

	$view_link = $base_url."includes/output.inc.php?section=evaluation&amp;go=default&amp;id=".$user_submitted_eval['id']."&amp;tb=1";

	if ($judging_open) {

		$edit_link = $base_url."index.php?section=evaluation&amp;go=scoresheet&amp;action=edit&amp;filter=".$tbl_id."&amp;sort=".$user_submitted_eval['evalScoresheet']."&amp;id=".$user_submitted_eval['id'];

		$actions .= "<div class=\"d-grid gap-1 mb-2\">";
		
		if (!$disable_add_edit) {
    		$actions .= "<a onclick=\"localStorage.clear();\" class=\"btn btn-sm btn-dark\" href=\"".$edit_link."\">".$label_edit_my_eval;
    		$actions .= "</a>";
    	}
		
		$actions .= "<a style=\"word-wrap:break-word;color:#fff;\" data-fancybox data-type=\"iframe\" class=\"btn btn-sm btn-secondary modal-window-link hide-loader\" href=\"".$view_link."\">";
		if (strpos($row_table_assignments['assignRoles'], "HJ") !== false) $actions .= $label_view_my_eval;
		else $actions .= $label_view;
		$actions .= "</a>";
		
		$actions .= "</div>";
		
	}

	else {
		$actions .= "<div class=\"d-grid gap-1 mb-2\">";
		$actions .= "<a style=\"color:#fff;\" data-fancybox data-type=\"iframe\" class=\"btn btn-sm btn-secondary modal-window-link hide-loader\" href=\"".$view_link."\">".$label_view;
		$actions .= "</a>";
		$actions .= "</div>";
	}

	// This is a regular (non-Lead, non-Head) judge who has scored the entry. The
	// Lead/Head reference row and Consensus field aren't shown to them, so surface
	// the score they themselves gave. ($score is this user's own component total,
	// computed above.) Lead/Head Judges already see their own number in the
	// reference row ("You: NN"), so the standalone line would just be redundant.
	if ((isset($score)) && (!$is_head_judge) && (!$is_flight_lead)) {
		$actions .= "<div class=\"text-center\">";
		$actions .= "<small>".$label_your_score.": <strong>".intval($score)."</strong></small>";
		$actions .= "</div>";
	}

	if ($judging_open) $notes .= " ".$evaluation_info_006;

}

else {
	
	if ($judging_open) { 
		
		if ($disable_add_edit) {
			$actions .= "<div class=\"d-grid mb-1\">";
			$actions .= "<a class=\"btn btn-sm btn-outline-secondary disabled\" href=\"".$add_link."\">".$label_add."</a>";
			$actions .= "</div>";
			$actions .= "<div class=\"text-center\">";
			$actions .= "<small>".$evaluation_info_028."</small>";
			$actions .= "</div>";
		}

		else {

			if (TESTING) {


				$actions .= "<div class=\"d-grid mb-1\">";		
				$actions .= "<a class=\"btn btn-block btn-sm btn-primary\" role=\"button\" href=\"#add-choose-".$row_entries['id']."\" data-bs-toggle=\"collapse\" aria-expanded=\"false\" aria-controls=\"add-choose-".$row_entries['id']."\">".$label_add."</a>";
				$actions .= "</div>";
				$actions .= "<div class=\"collapse\" id=\"add-choose-".$row_entries['id']."\">";
				$actions .= "<p class=\"mt-1 lh-sm\"><small>Choose a scoresheet (demo mode only - Admins choose the official scoresheet for the competition):</small></p>";
				$actions .= "<section class=\"d-grid gap-1 mt-1 mb-2\">";
				$actions .= "<a onclick=\"localStorage.clear();\" class=\"btn btn-block btn-sm btn-secondary\" href=\"".$add_link_full."\">Classic</a>";
				if ($row_style['brewStyleType'] <= 3) $actions .= "<a onclick=\"localStorage.clear();\" class=\"btn btn-block btn-sm btn-secondary\" href=\"".$add_link_structured."\">Structured</a>";
				if (($row_style['brewStyleType'] == 1) || ($row_style['brewStyleType'] == 2)) {
					if ($row_style['brewStyleType'] == 1) $actions .= "<a onclick=\"localStorage.clear();\" class=\"btn btn-block btn-sm btn-secondary\" href=\"".$add_link_checklist."\">Checklist</a>";
					if ($row_style['brewStyleType'] == 2) $actions .= "<a onclick=\"localStorage.clear();\" class=\"btn btn-block btn-sm btn-secondary\" href=\"".$add_link_nw_cider."\">NW Cider</a>";
				}
				$actions .= "</section>"; // end d-grid
				$actions .= "</div>"; // end collapse
			}

			else {
				$actions .= "<div class=\"d-grid mb-2\">";
				$actions .= "<a onclick=\"localStorage.clear();\" class=\"btn btn-sm btn-primary\" href=\"".$add_link."\">".$label_add."</a>";
				$actions .= "</div>";
			}

		}

		if (!$queued) $notes .= "<span class=\"text-primary\">".$evaluation_info_010."</span>";
		
		if (($score_previous_other) && ($scored_by_user)) {
			
			$notes .= "<div class=\"text-success mb-1\">".$evaluation_info_026."</div>";

		}

	}

}

if (($judging_open) && (strpos($row_table_assignments['assignRoles'], "HJ") !== false) && ($score_previous_other)) {

	foreach ($eval_scores as $key => $value) {
		if ($value['eid'] == $row_entries['id']) {
			if ($value['judge_id'] != $_SESSION['user_id']) {
				$score_previous_id = $value['id'];
				$score_previous = $value['judge_score'];
				$view_link = $base_url."includes/output.inc.php?section=evaluation&amp;go=default&amp;id=".$score_previous_id."&amp;tb=1";
				$actions .= "<div class=\"d-grid\" style=\"margin-top: 5px;\">";
				$actions .= "<a style=\"word-wrap:break-word;color:#fff;\" data-fancybox data-type=\"iframe\" class=\"btn btn-sm btn-dark modal-window-link hide-loader\" href=\"".$view_link."\">";
				$actions .= $label_view_other_judge_eval;
				$actions .= " (";
				$actions .= $label_score.": ".$score_previous;
				$actions .= ")";
				$actions .= "</a>";
				$actions .= "</div>";
			}	
		}
	}

}

if (($judging_open) && (strpos($row_table_assignments['assignRoles'], "HJ") === false) && ((!empty($eval_places)) && (count(array_unique($eval_places)) === 1))) {
	$actions .= "<div class=\"text-center\"><small>".$label_place_awarded.": ".display_place($eval_places[0],1)."</small></div>";
}

if (($score_previous) || ($score_previous_other)) {
	$table_scored_entries_count += 1;
	if ((!$queued) && ($user_flight)) $flight_scored_entries_count += 1; 
} 
?>