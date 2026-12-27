<?php
/*
 * Module:      process_judging_assignments.inc.php
 * Description: This module does all the heavy lifting for adding/editing info in the "judging_assignments" table
 * ----------------------------------------------------
 * Role functionality commented out
 * Search for Activate for Roles
 */

if ((isset($_SERVER['HTTP_REFERER'])) && ((isset($_SESSION['loginUsername'])) && ($_SESSION['userLevel'] <= 1))) {

	$errors = FALSE;
	$error_output = array();
	$_SESSION['error_output'] = "";

	if ($action == "update") {

		if ($_SESSION['jPrefsQueued'] == "N") {

			//print_r($_POST);
			//exit;

			// -----------------------------------------------------------------
			// Role completeness guard (hard stop). Before writing anything,
			// confirm the table being saved will have a complete leadership set
			// once this submit is applied: one Head Judge (HJ) for the table
			// (chosen in the head_judge_choose dropdown and actually assigned to
			// a flight here), plus a Lead Judge (LJ) for every flight on a
			// multi-flight table EXCEPT the flight the Head Judge sits on (the
			// HJ leads that one). Single-flight tables need only the HJ. The
			// consensus workflow relies on these roles, so an incomplete set is
			// rejected and nothing is saved. Enforced only when at least one
			// judge is being assigned - clearing a table is still allowed.
			// A client-side mirror (admin/judging_assign.admin.php) catches this
			// first with a specific message; this is the server-side guarantee.
			if ((isset($_POST['random'])) && (is_array($_POST['random']))) {

				$guard_assigned = array();    // bid => flight (final assigned state)
				$guard_lj_flights = array();  // flight numbers that will have an LJ

				foreach ($_POST['random'] as $g_random) {
					$g_flight = (isset($_POST['assignFlight'.$g_random])) ? (int) $_POST['assignFlight'.$g_random] : 0;
					if ($g_flight > 0) {
						$guard_assigned[(int) $_POST['bid'.$g_random]] = $g_flight;
						if (!empty($_POST['lead_judge'.$g_random])) $guard_lj_flights[] = $g_flight;
					}
				}

				if (!empty($guard_assigned)) {

					$guard_hj = (isset($_POST['head_judge_choose'])) ? trim((string) $_POST['head_judge_choose']) : "";

					if (($guard_hj === "") || (!isset($guard_assigned[(int) $guard_hj]))) {
						$errors = TRUE;
						$error_output[] = "A Head Judge must be selected for this table and must be assigned to a flight on it before the assignment can be saved.";
					}
					else {
						$guard_hj_flight = $guard_assigned[(int) $guard_hj];
						$guard_flights = array_unique(array_values($guard_assigned));
						if (count($guard_flights) > 1) {
							sort($guard_flights);
							foreach ($guard_flights as $g_f) {
								if ($g_f == $guard_hj_flight) continue; // HJ leads their own flight
								if (!in_array($g_f, $guard_lj_flights)) {
									$errors = TRUE;
									$error_output[] = "Flight ".$g_f." needs a Lead Judge before this multi-flight table can be saved.";
								}
							}
						}
					}

				} // end if (!empty($guard_assigned))

			} // end role completeness guard

			if (!$errors) {

			foreach ($_POST['random'] as $random) {

				$roles = array();
				$assignRoles = "";
				$roles_only_update = FALSE;

				// Flight-level Lead Judge (Traditional mode). When the Lead Judge
				// box is checked for this row, stamp the 'LJ' role onto the flight
				// assignment written below; unchecked leaves the role blank, which
				// clears any prior LJ on that row.
				if (!empty($_POST['lead_judge'.$random])) $assignRoles = "LJ";

				/*
				// Activate for Roles
				if (!empty($_POST['head_judge'.$random])) $roles[] = $_POST['head_judge'.$random];
				if (!empty($_POST['lead_judge'.$random])) $roles[] = $_POST['lead_judge'.$random];
				if (!empty($_POST['minibos_judge'.$random])) $roles[] = $_POST['minibos_judge'.$random];
				if (!empty($roles)) $assignRoles = implode(", ",$roles);

				if ((!isset($_POST['unassign'.$random])) && (($_POST['rolesPrevDefined'.$random] == 1) || ($_POST['rolesPrevDefined'.$random] == 0)) && (!empty($assignRoles))) $roles_only_update = TRUE;
				elseif ((!isset($_POST['unassign'.$random])) && ($_POST['rolesPrevDefined'.$random] == 1) && (empty($assignRoles))) $roles_only_update = TRUE;

				*/

				// Set up insert/update vars
				$bid = sterilize($_POST['bid'.$random]);
				$assignment = sterilize($_POST['assignment'.$random]);
				$assignTable = sterilize($_POST['assignTable'.$random]);
				$assignFlight = isset($_POST['assignFlight'.$random]) ? sterilize($_POST['assignFlight'.$random]) : null;
				$assignRound = sterilize($_POST['assignRound'.$random]);
				$assignLocation = sterilize($_POST['assignLocation'.$random]);
				$assignPlanning = sterilize($_SESSION['jPrefsTablePlanning']);
				$assignRoles = sterilize($assignRoles);

				$data = array(
					'bid' => blank_to_null($bid),
					'assignment' => blank_to_null($assignment),
					'assignTable' => blank_to_null($assignTable),
					'assignFlight' => blank_to_null($assignFlight),
					'assignRound' => blank_to_null($assignRound),
					'assignLocation' => blank_to_null($assignLocation),
					'assignPlanning' => blank_to_null($assignPlanning),
					'assignRoles' => blank_to_null($assignRoles)
				);

				if (isset($_POST['unassign'.$random])) $unassign = $_POST['unassign'.$random];
				else $unassign = 0;

				// Check to see if participant is 1) not being "unassigned" and reassigned, and 2) being assigned.
				if (($unassign == 0) && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] > 0))) {

					//Perform check to see if a record is in the DB. If not, insert a new record.
					// If so, see will update
					$db_conn->where("bid", sterilize($_POST['bid'.$random]));
					$db_conn->where("assignTable", sterilize($_POST['assignTable'.$random]));
					$db_conn->where("assignRound", sterilize($_POST['assignRound'.$random]));
					$db_conn->where("assignFlight", sterilize($_POST['assignFlight'.$random]));
					$db_conn->where("assignLocation", sterilize($_POST['assignLocation'.$random]));
					$row_flights = $db_conn->getOne($prefix."judging_assignments", "id");
					$totalRows_flights = $db_conn->count;

					if ($totalRows_flights == 0) {

						$update_table = $prefix."judging_assignments";
						$result = $db_conn->insert ($update_table, $data);
						if (!$result) {
							$error_output[] = $db_conn->getLastError();
							$errors = TRUE;
						}

					}

					else {

						$update_table = $prefix."judging_assignments";
						$db_conn->where ('id', sterilize($row_flights['id']));
						$result = $db_conn->update ($update_table, $data);
						if (!$result) {
							$error_output[] = $db_conn->getLastError();
							$errors = TRUE;
						}

					}

				} // end if (($unassign == 0) && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] > 0)))

				// One Lead Judge per flight: if this judge was just made Lead
				// Judge, strip the LJ role from any OTHER judge on the same
				// table/round/flight. Only rows whose role is exactly 'LJ' are
				// touched, so a Head Judge (HJ) designation is never disturbed.
				if (($assignRoles == "LJ") && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] > 0))) {

					$update_table = $prefix."judging_assignments";
					$db_conn->where ('assignTable', sterilize($_POST['assignTable'.$random]));
					$db_conn->where ('assignRound', sterilize($_POST['assignRound'.$random]));
					$db_conn->where ('assignFlight', sterilize($_POST['assignFlight'.$random]));
					$db_conn->where ('bid', sterilize($_POST['bid'.$random]), '!=');
					$db_conn->where ('assignRoles', 'LJ');
					$result = $db_conn->update ($update_table, array('assignRoles' => null));

				} // end one-Lead-Judge-per-flight enforcement

				if (($unassign > 0) && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] > 0))) {

					$update_table = $prefix."judging_assignments";
					$db_conn->where ('id', sterilize($_POST['unassign'.$random]));
					$result = $db_conn->update ($update_table, $data);
					if (!$result) {
						$error_output[] = $db_conn->getLastError();
						$errors = TRUE;
					}

				} // end if (($unassign > 0) && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] > 0)))

				// If already assigned but updating judge roles...
				if (($roles_only_update) && ($_POST['id'.$random] > 0)) {

					$update_table = $prefix."judging_assignments";
					$data = array('assignRoles' => blank_to_null($assignRoles));
					$db_conn->where ('id', sterilize($_POST['id'.$random]));
					$result = $db_conn->update ($update_table, $data);
					if (!$result) {
						$error_output[] = $db_conn->getLastError();
						$errors = TRUE;
					}

				} // end if (($roles_only_update) && ($_POST['id'.$random] > 0))

				if (($unassign > 0) && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] == 0))) {

					/**
					 * GitHub issue #1751/#1754: this used to re-derive the row to delete via
					 * its own bid+assignRound+assignLocation lookup rather than just using
					 * $unassign (already the correct, assignTable-scoped id - lib/admin.lib.php's
					 * unassign() computed it at render time and posted it as this exact field).
					 * assignLocation is only a snapshot of the table's location taken when the
					 * assignment was made, not a live reference, so that re-lookup could silently
					 * miss the intended row (if the table's location had since changed) or match a
					 * different table's row entirely (if another assignment happened to share the
					 * same bid+round+location) - either way deleting the wrong thing or nothing at
					 * all. Delete by the id already in hand instead, matching the equivalent Queued
					 * Judging branch below (~line 263), which never had this indirection.
					 */
					$update_table = $prefix."judging_assignments";
					$db_conn->where ('id', sterilize($unassign));
					$result = $db_conn->delete($update_table);
					if (!$result) {
						$error_output[] = $db_conn->getLastError();
						$errors = TRUE;
					}

				} // end if (($unassign > 0) && ((isset($_POST['assignFlight'.$random])) && ($_POST['assignFlight'.$random] == 0)))

			} // end foreach

			if ((isset($_POST['head_judge_choose'])) && (!empty($_POST['head_judge_choose']))) {

				// $random is left over from the foreach above and only holds
				// whatever value its last iteration happened to have - not a
				// reliable reference to this table. $id is what this whole
				// request is scoped to (the queued-mode branch below already
				// uses it the same way for the identical purpose).
				$update_table = $prefix."judging_assignments";
				$data = array('assignRoles' => 'HJ');
				$db_conn->where ('bid', sterilize($_POST['head_judge_choose']));
				$db_conn->where ('assignTable', sterilize($id));
				$result = $db_conn->update ($update_table,$data);
				if (!$result) {
					$error_output[] = $db_conn->getLastError();
					$errors = TRUE;
				}
		
			} // end if ((isset($_POST['head_judge_choose'])) && (!empty($_POST['head_judge_choose'])))

			} // end if (!$errors) - role completeness guard passed

	  	} // end if ($_SESSION['jPrefsQueued'] == "N")

	  	if ($_SESSION['jPrefsQueued'] == "Y") {

			// Role completeness guard (hard stop) for Queued judging. Queued has
			// no flights - one shared pool judged by pairs - so the rule is by
			// count: judging is done in pairs, each pair has one lead, and the
			// Head Judge leads their own pair. A table being saved needs an EVEN
			// number of judges, exactly one Head Judge, and (judges / 2) - 1 Lead
			// Judges. Only enforced when judges are being assigned; clearing a
			// table is allowed. Client-side mirror lives in judging_assign.admin.php;
			// this is the server-side guarantee.
			if ((isset($_POST['random'])) && (is_array($_POST['random']))) {

				$guard_n = 0; $guard_hj = 0; $guard_lj = 0;
				foreach ($_POST['random'] as $g_random) {
					$g_round = (isset($_POST['assignRound'.$g_random])) ? (int) $_POST['assignRound'.$g_random] : 0;
					if ($g_round > 0) {
						$guard_n++;
						if (!empty($_POST['head_judge'.$g_random])) $guard_hj++;
						elseif (!empty($_POST['lead_judge'.$g_random])) $guard_lj++;
					}
				}

				if ($guard_n > 0) {
					if (($guard_n % 2) !== 0) {
						$errors = TRUE;
						$error_output[] = "Judging is done in pairs, so this table needs an even number of judges before the assignment can be saved.";
					}
					elseif ($guard_hj !== 1) {
						$errors = TRUE;
						$error_output[] = "This table needs exactly one Head Judge before the assignment can be saved.";
					}
					elseif ($guard_lj !== (($guard_n / 2) - 1)) {
						$errors = TRUE;
						$error_output[] = "This table has ".$guard_n." judges (".($guard_n / 2)." pairs), so it needs 1 Head Judge and ".(($guard_n / 2) - 1)." Lead Judge(s) - one lead per pair.";
					}
				}

			} // end Queued role completeness guard

			if (!$errors) {

			foreach ($_POST['random'] as $random) {

				$roles = array();
				$assignRoles = "";
				$roles_only_update = FALSE;

				if (!empty($_POST['head_judge'.$random])) $roles[] = $_POST['head_judge'.$random];
				if (!empty($_POST['lead_judge'.$random])) $roles[] = $_POST['lead_judge'.$random];
				if (!empty($_POST['minibos_judge'.$random])) $roles[] = $_POST['minibos_judge'.$random];
				if (!empty($roles)) $assignRoles = implode(", ",$roles);

				// Set up insert/update vars
				$bid = sterilize($_POST['bid'.$random]);
				$assignment = sterilize($_POST['assignment'.$random]);
				$assignTable = sterilize($id);
				$assignFlight = 1;
				$assignRound = sterilize($_POST['assignRound'.$random]);
				$assignLocation = sterilize($_POST['assignLocation'.$random]);
				$assignPlanning = sterilize($_SESSION['jPrefsTablePlanning']);
				$assignRoles = sterilize($assignRoles);

				$data = array(
					'bid' => blank_to_null($bid),
					'assignment' => blank_to_null($assignment),
					'assignTable' => blank_to_null($assignTable),
					'assignFlight' => blank_to_null($assignFlight),
					'assignRound' => blank_to_null($assignRound),
					'assignLocation' => blank_to_null($assignLocation),
					'assignPlanning' => blank_to_null($assignPlanning),
					'assignRoles' => blank_to_null($assignRoles)
				);

				if ((!isset($_POST['unassign'.$random])) && (($_POST['rolesPrevDefined'.$random] == 1) || ($_POST['rolesPrevDefined'.$random] == 0)) && (!empty($assignRoles))) $roles_only_update = TRUE;
				elseif ((!isset($_POST['unassign'.$random])) && ($_POST['rolesPrevDefined'.$random] == 1) && (empty($assignRoles))) $roles_only_update = TRUE;

				// Check to see if participant is 1) not being "unassigned" and reassigned, and 2) being assigned.
				if (((isset($_POST['unassign'.$random])) && ($_POST['unassign'.$random] == 0)) && ((isset($_POST['assignRound'.$random])) && ($_POST['assignRound'.$random] > 0)))  {

					// Perform check to see if a record is in the DB. If not, insert a new record.
					// If so, update
					/**
					 * GitHub issue #1751: this checked bid+assignRound+assignLocation only, with
					 * no assignTable filter - so a judge already assigned to a DIFFERENT table that
					 * happens to share the same round+location (common; multiple tables commonly
					 * run at the same session) made this count come back >0, and the new assignment
					 * for the table actually being edited was silently skipped - no error, no
					 * insert, "Info Edited Successfully" shown regardless. Scope to this table
					 * instead of matching by location: assignTable+assignRound+bid already uniquely
					 * identifies "this judge's assignment at this table for this round" on its own,
					 * and unlike assignLocation (a snapshot taken when the assignment was made, not
					 * a live reference - see the assignLocation staleness bug fixed for issue #1754)
					 * it can never go stale. Matches the equivalent non-Queued check above (~line 71).
					 */
					$db_conn->where("bid", sterilize($_POST['bid'.$random]));
					$db_conn->where("assignTable", $assignTable);
					$db_conn->where("assignRound", sterilize($_POST['assignRound'.$random]));
					$row_flights = $db_conn->getOne($judging_assignments_db_table, "COUNT(*) as 'count'");

					if ($row_flights['count'] == 0) {

						$update_table = $prefix."judging_assignments";
						$result = $db_conn->insert ($update_table, $data);
						if (!$result) {
							$error_output[] = $db_conn->getLastError();
							$errors = TRUE;
						}

					}

				} // end if (((isset($_POST['unassign'.$random])) && ($_POST['unassign'.$random] == 0)) && ((isset($_POST['assignRound'.$random])) && ($_POST['assignRound'.$random] > 0)))

				// If already assigned but updating judge roles...
				if (($roles_only_update) && ($_POST['id'.$random] > 0)) {

					$update_table = $prefix."judging_assignments";
					$data = array('assignRoles' => blank_to_null($assignRoles));
					$db_conn->where ('id', sterilize($_POST['id'.$random]));
					$result = $db_conn->update ($update_table, $data);
					if (!$result) {
						$error_output[] = $db_conn->getLastError();
						$errors = TRUE;
					}

				} // end if (($roles_only_update) && ($_POST['id'.$random] > 0))

				if (((isset($_POST['unassign'.$random])) && ($_POST['unassign'.$random] > 0)) && ((isset($_POST['assignRound'.$random])) && ($_POST['assignRound'.$random] > 0))) {
		
					$update_table = $prefix."judging_assignments";
					$db_conn->where ('id', sterilize($_POST['unassign'.$random]));
					$result = $db_conn->update ($update_table, $data);
					if (!$result) {
						$error_output[] = $db_conn->getLastError();
						$errors = TRUE;
					}

				} // end if (((isset($_POST['unassign'.$random])) && ($_POST['unassign'.$random] > 0)) && ((isset($_POST['assignRound'.$random])) && ($_POST['assignRound'.$random] > 0))) 

				if (((isset($_POST['unassign'.$random])) && ($_POST['unassign'.$random] > 0)) && ((isset($_POST['assignRound'.$random])) && ($_POST['assignRound'.$random] == 0))) {

					$update_table = $prefix."judging_assignments";
					$db_conn->where ('id', sterilize($_POST['unassign'.$random]));
					$result = $db_conn->delete($update_table);
					if (!$result) {
						$error_output[] = $db_conn->getLastError();
						$errors = TRUE;
					}

				} // end if (((isset($_POST['unassign'.$random])) && ($_POST['unassign'.$random] > 0)) && ((isset($_POST['assignRound'.$random])) && ($_POST['assignRound'.$random] == 0)))

			} // end foreach

			} // end if (!$errors) - Queued role completeness guard passed

		}  // end if ($_SESSION['jPrefsQueued'] == "Y")

		if (!empty($error_output)) $_SESSION['error_output'] = $error_output;

		$redirect = $base_url."index.php?section=admin&go=judging_tables&msg=2";
		if ($errors) $redirect = $base_url."index.php?section=admin&go=judging_tables&msg=3";
		$redirect = prep_redirect_link($redirect);
		$redirect_go_to = sprintf("Location: %s", $redirect);
	
	}

} else {
	
	$redirect = $base_url."index.php?msg=98";
	$redirect = prep_redirect_link($redirect);
	$redirect_go_to = sprintf("Location: %s", $redirect);

}

?>