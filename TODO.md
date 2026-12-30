# Das Braumeiststück — TODO

Running list of deferred work and temporary hardcodes to revisit.

## Temporary hardcodes to revisit

- [ ] **Make the Pro-Am + AHA registration questions an admin toggle** *(added 2026-12-30)*
  - **What:** Das Braumeisterstück has no Pro-Am competition, so the Pro-Am question is
    currently **hard-disabled** in the registration/brewer forms so participants don't
    infer a Pro-Am exists simply because we asked. The **AHA membership number** field is
    hard-disabled for the same reason (it's only needed for Pro-Am). Both should be
    restored/toggled **together**.
  - **Where (temporary code, marked `TEMPORARY (2026-12-30)`):**
    - `pub/register.pub.php` —
      - Pro-Am `<section id="proAm">`: the `prefsProEdition == 0` condition was forced to
        `if (false)`, so the existing hidden-default branch (`brewerProAm = 0`) always runs.
      - AHA `<section id="aha-number">`: wrapped in
        `if (false) { … } else { <input type="hidden" name="brewerAHA" value=""> }`.
    - `pub/brewer_form_1.pub.php` —
      - Pro-Am `<section id="proAm">` wrapped in
        `if (false) { … } else { <input type="hidden" name="brewerProAm" value="0"> }`.
      - AHA `<section id="aha-number">` wrapped in
        `if (false) { … } else { <input type="hidden" name="brewerAHA" value=""> }`.
      - (MHP field left visible.)
  - **Note:** the parallel `sections/brewer_form_1.sec.php` has the same question but is
    **not wired into the active (PUB) template tree**; if `sections/` is ever activated,
    apply the same change there.
  - **Long-term:** add a proper preference (e.g. `prefsProAmEnabled`) with an admin UI
    toggle, and gate both the Pro-Am question and the AHA number field on it instead of
    the hardcodes. Then remove the `TEMPORARY` blocks above.

## Paid-entry cap — cleanups / enhancements

- [ ] **Align the Barcode Check-in cap recompute to the DB gate** *(added 2026-12-30)*
  - **What:** `includes/process/process_barcode_check_in.inc.php` gates its
    `table_limit()` recompute on `$_SESSION['jPrefsTablePlanning']`, which is derived from
    `judging_flights` and can be stale/0. The PayPal IPN (`ppv.php`) and the admin paid
    toggle (`ajax/save.ajax.php`) instead read `judging_preferences.jPrefsTablePlanning`
    directly — that's the reliable gate.
  - **Impact: low / not a launch blocker.** Barcode Check-in runs *after* registration and
    payment close, by which point the at-limit flag has no active consumer (pay page, entry
    add form, PayPal gate are all inactive). Worst case is a stale availability state on the
    admin "Add an Entry For…" form post-close. Logged for consistency; promote to a fix if
    desired.

- [ ] **(Enhancement) Make the Pay page cap block per-entry instead of all-or-nothing** *(added 2026-12-30)*
  - **What:** when any one unpaid entry is in a full category, the whole PayPal button is
    disabled, so a brewer can't pay their other (open-category) entries until they delete the
    blocked one. Current messaging tells them to delete it to pay the rest.
  - **Decision (2026-12-30):** keep the all-or-nothing behavior for now; revisit as a future
    enhancement to let open-category entries remain independently payable.
