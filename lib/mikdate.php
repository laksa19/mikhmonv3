<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// RouterOS expiry-date helpers that accept BOTH date formats:
//   - RouterOS v6 / older v7:  "nov/28/2026"            (mmm/dd/yyyy)
//   - RouterOS v7.10+:         "2026-11-28"             (yyyy-mm-dd, ISO)
// Each may be followed by " HH:MM:SS". Mikhmon stores the voucher expiry in the
// hotspot user comment using the router's own date format, so the PHP side must
// read either one.

if (!function_exists('mik_month_map')) {
    function mik_month_map() {
        return array('jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
            'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12);
    }
}

if (!function_exists('mik_is_exp_format')) {
    /**
     * True when $s begins with a RouterOS date (either format). Used to tell an
     * expiry-date comment apart from other comment kinds (e.g. "vc-..."/"up-...").
     */
    function mik_is_exp_format($s) {
        $s = (string)$s;
        return preg_match('~^[A-Za-z]{3}/\d{2}/\d{4}~', $s) === 1
            || preg_match('~^\d{4}-\d{2}-\d{2}~', $s) === 1;
    }
}

if (!function_exists('mik_parse_exp')) {
    /**
     * Parse a RouterOS expiry string (either format, optional time).
     * Returns array('y','m','d','H','i','s','iso'=>'Y-m-d','ts'=>int) or null.
     * $ts is a sortable integer (UTC, from gmmktime) for comparisons; it is NOT
     * meant as a precise local timestamp, only for before/after ordering.
     */
    function mik_parse_exp($s) {
        $s = trim((string)$s);
        $y = $mo = $d = null;
        if (preg_match('~^([A-Za-z]{3})/(\d{2})/(\d{4})~', $s, $m)) {
            $map = mik_month_map();
            $key = strtolower($m[1]);
            if (!isset($map[$key])) {
                return null;
            }
            $y = (int)$m[3];
            $mo = $map[$key];
            $d = (int)$m[2];
        } elseif (preg_match('~^(\d{4})-(\d{2})-(\d{2})~', $s, $m)) {
            $y = (int)$m[1];
            $mo = (int)$m[2];
            $d = (int)$m[3];
        } else {
            return null;
        }
        if (!checkdate($mo, $d, $y)) {
            return null;
        }
        $H = $i = $sec = 0;
        if (preg_match('~(\d{2}):(\d{2}):(\d{2})~', $s, $t)) {
            $H = (int)$t[1];
            $i = (int)$t[2];
            $sec = (int)$t[3];
        }
        return array(
            'y' => $y, 'm' => $mo, 'd' => $d, 'H' => $H, 'i' => $i, 's' => $sec,
            'iso' => sprintf('%04d-%02d-%02d', $y, $mo, $d),
            'ts' => gmmktime($H, $i, $sec, $mo, $d, $y),
        );
    }
}
