<?php

/**
 * LoginThrottler provides rate-limiting, progressive delay,
 * and temporary lockout protection per (username, IP) pair against brute-force attacks.
 *
 * Supports separate tracking buckets for credential failures (default: 3 fails -> 3 min lock)
 * and captcha failures (default: 10 fails -> 3 min lock).
 *
 * Isolating attempts per (username, IP) ensures that failed attempts from PC X
 * only lock PC X for that username, without locking the legitimate user on PC B.
 *
 * Designed to fail-open gracefully: if smis_adm_login_attempt table does not
 * exist (e.g. before initial database upgrade/migration), all throttling is bypassed.
 *
 * @author : Nurul Huda <goblooge@gmail.com>
 * @since  : 1 November 2026
 * @license: LGPLv3
 */
class LoginThrottler
{
    private static $table_exists = null;

    /**
     * Check if the smis_adm_login_attempt table exists in the database.
     * Caches the result in memory for the lifetime of the request.
     *
     * @param DBController|null $wpdb
     * @return bool
     */
    public static function isTableAvailable($wpdb)
    {
        if (self::$table_exists !== null) {
            return self::$table_exists;
        }
        if ($wpdb === null) {
            self::$table_exists = false;
            return false;
        }

        try {
            if (method_exists($wpdb, 'is_exist')) {
                self::$table_exists = (bool)$wpdb->is_exist('smis_adm_login_attempt');
            } else {
                $row = $wpdb->get_row("SHOW TABLES LIKE 'smis_adm_login_attempt'");
                self::$table_exists = ($row !== null);
            }
        } catch (\Throwable $e) {
            self::$table_exists = false;
        }

        return self::$table_exists;
    }

    /**
     * Check whether login/captcha throttling is both enabled in settings (default off = "0")
     * and backed by an existing smis_adm_login_attempt table.
     */
    public static function isEnabled($wpdb, $db = null)
    {
        if (!self::isTableAvailable($wpdb)) {
            return false;
        }
        if ($db === null || !function_exists('getSettings')) {
            return false;
        }
        return trim((string)getSettings($db, 'smis_login_throttle_enabled', '0')) === '1';
    }

    /**
     * Reset cached table availability (primarily for tests).
     */
    public static function resetCache()
    {
        self::$table_exists = null;
    }

    /**
     * Normalize target username/key for consistent case-insensitive matching.
     */
    public static function normalizeTarget($target, $prefix = '')
    {
        $norm = strtolower(trim((string)$target));
        if ($prefix !== '') {
            $norm = $prefix . ($norm !== '' ? $norm : '*');
        }
        return substr($norm, 0, 100);
    }

    /**
     * Resolve client IP from REMOTE_ADDR (ignores spoofable forwarding headers).
     */
    public static function getClientIP($ip = null)
    {
        if ($ip !== null && $ip !== '') {
            $candidate = trim((string)$ip);
        } else {
            $candidate = isset($_SERVER['REMOTE_ADDR']) ? trim((string)$_SERVER['REMOTE_ADDR']) : '0.0.0.0';
        }
        return filter_var($candidate, FILTER_VALIDATE_IP) ? substr($candidate, 0, 64) : '0.0.0.0';
    }

    /**
     * Check if the given (target, ip) combination is currently locked out.
     * If the table does not exist, returns not locked.
     */
    public static function checkLockout($wpdb, $target, $db = null, $ip = null, $prefix = '')
    {
        $normalized_target = self::normalizeTarget($target, $prefix);
        if (!self::isEnabled($wpdb, $db) || $normalized_target === '') {
            return array('locked' => false, 'remaining_seconds' => 0);
        }

        try {
            $escaped_target = $wpdb->escapeString($normalized_target);
            $escaped_ip = $wpdb->escapeString(self::getClientIP($ip));
            $query = "SELECT attempt, locked_until FROM smis_adm_login_attempt WHERE username = '{$escaped_target}' AND ip = '{$escaped_ip}' LIMIT 1";
            $row = $wpdb->get_row($query);

            if ($row !== null && !empty($row->locked_until)) {
                $locked_until_ts = strtotime($row->locked_until);
                if ($locked_until_ts !== false && $locked_until_ts > time()) {
                    $remaining = $locked_until_ts - time();
                    return array('locked' => true, 'remaining_seconds' => $remaining);
                }
            }
        } catch (\Throwable $e) {
            // Fail open on any database error
            return array('locked' => false, 'remaining_seconds' => 0);
        }

        return array('locked' => false, 'remaining_seconds' => 0);
    }

    /**
     * Check if the given (target, ip) combination is locked due to failed captcha attempts.
     */
    public static function checkCaptchaLockout($wpdb, $target, $db = null, $ip = null)
    {
        return self::checkLockout($wpdb, $target, $db, $ip, 'captcha:');
    }

    /**
     * Apply progressive sleep delay if previous failed attempts exist for this (target, ip).
     */
    public static function applyProgressiveDelay($wpdb, $target, $db = null, $ip = null, $prefix = '')
    {
        $normalized_target = self::normalizeTarget($target, $prefix);
        if (!self::isEnabled($wpdb, $db) || $normalized_target === '') {
            return 0;
        }

        try {
            $delay_seconds = 1;
            if ($db !== null && function_exists('getSettings')) {
                $delay_seconds = max(0, intval(getSettings($db, 'smis_login_delay_seconds', '1')));
            }
            if ($delay_seconds <= 0) {
                return 0;
            }

            $escaped_target = $wpdb->escapeString($normalized_target);
            $escaped_ip = $wpdb->escapeString(self::getClientIP($ip));
            $row = $wpdb->get_row("SELECT attempt, locked_until FROM smis_adm_login_attempt WHERE username = '{$escaped_target}' AND ip = '{$escaped_ip}' LIMIT 1");

            if ($row !== null && intval($row->attempt) > 0) {
                if (!empty($row->locked_until) && strtotime($row->locked_until) !== false && strtotime($row->locked_until) <= time()) {
                    return 0;
                }
                $sleep_time = min(10, intval($row->attempt) * $delay_seconds);
                if ($sleep_time > 0) {
                    sleep($sleep_time);
                    return $sleep_time;
                }
            }
        } catch (\Throwable $e) {
            // Ignore delay error
        }

        return 0;
    }

    /**
     * Record a failed attempt against configurable max attempts and lock duration settings.
     */
    private static function recordFailureWithConfig($wpdb, $target, $db, $ip, $prefix, $maxKey, $defaultMax, $lockKey, $defaultLockMinutes)
    {
        $default = array('attempt' => 0, 'locked' => false, 'lock_minutes' => $defaultLockMinutes);
        $normalized_target = self::normalizeTarget($target, $prefix);
        if (!self::isEnabled($wpdb, $db) || $normalized_target === '') {
            return $default;
        }

        try {
            $max_attempts = $defaultMax;
            $lock_minutes = $defaultLockMinutes;
            if ($db !== null && function_exists('getSettings')) {
                $max_attempts = max(1, intval(getSettings($db, $maxKey, (string)$defaultMax)));
                $lock_minutes = max(1, intval(getSettings($db, $lockKey, (string)$defaultLockMinutes)));
            }

            $escaped_target = $wpdb->escapeString($normalized_target);
            $escaped_ip = $wpdb->escapeString(self::getClientIP($ip));
            $now_ts = time();
            $now = date('Y-m-d H:i:s', $now_ts);

            $row = $wpdb->get_row("SELECT id, attempt, locked_until FROM smis_adm_login_attempt WHERE username = '{$escaped_target}' AND ip = '{$escaped_ip}' LIMIT 1");

            if ($row !== null) {
                $expired_lock = !empty($row->locked_until) && strtotime($row->locked_until) !== false && strtotime($row->locked_until) <= $now_ts;
                $new_attempt = $expired_lock ? 1 : (intval($row->attempt) + 1);
                $locked_sql = "NULL";
                $is_locked = false;
                if ($new_attempt >= $max_attempts) {
                    $locked_until = date('Y-m-d H:i:s', $now_ts + ($lock_minutes * 60));
                    $locked_sql = "'{$locked_until}'";
                    $is_locked = true;
                }
                $query = "UPDATE smis_adm_login_attempt SET attempt = {$new_attempt}, last_attempt = '{$now}', ip = '{$escaped_ip}', locked_until = {$locked_sql} WHERE id = '{$row->id}'";
                $wpdb->query($query);
                return array('attempt' => $new_attempt, 'locked' => $is_locked, 'lock_minutes' => $lock_minutes);
            } else {
                $new_attempt = 1;
                $locked_sql = "NULL";
                $is_locked = false;
                if ($new_attempt >= $max_attempts) {
                    $locked_until = date('Y-m-d H:i:s', $now_ts + ($lock_minutes * 60));
                    $locked_sql = "'{$locked_until}'";
                    $is_locked = true;
                }
                $query = "INSERT INTO smis_adm_login_attempt (`username`, `ip`, `attempt`, `last_attempt`, `locked_until`) VALUES ('{$escaped_target}', '{$escaped_ip}', {$new_attempt}, '{$now}', {$locked_sql})";
                $wpdb->query($query);
                return array('attempt' => $new_attempt, 'locked' => $is_locked, 'lock_minutes' => $lock_minutes);
            }
        } catch (\Throwable $e) {
            // Fail open
            return $default;
        }
    }

    /**
     * Record a failed credential login attempt for the (target, ip) pair.
     */
    public static function recordFailure($wpdb, $target, $db = null, $ip = null)
    {
        return self::recordFailureWithConfig(
            $wpdb,
            $target,
            $db,
            $ip,
            '',
            'smis_login_max_attempt',
            3,
            'smis_login_lock_minutes',
            3
        );
    }

    /**
     * Record a failed captcha attempt for the (target, ip) pair (default max 10 -> lock 3 min).
     */
    public static function recordCaptchaFailure($wpdb, $target, $db = null, $ip = null)
    {
        return self::recordFailureWithConfig(
            $wpdb,
            $target,
            $db,
            $ip,
            'captcha:',
            'smis_login_captcha_max_attempt',
            10,
            'smis_login_captcha_lock_minutes',
            3
        );
    }

    /**
     * Clear login attempts on successful authentication for this (target, ip) pair only.
     */
    public static function recordSuccess($wpdb, $target, $ip = null, $prefix = '')
    {
        $normalized_target = self::normalizeTarget($target, $prefix);
        if (!self::isTableAvailable($wpdb) || $normalized_target === '') {
            return;
        }

        try {
            $escaped_target = $wpdb->escapeString($normalized_target);
            $escaped_ip = $wpdb->escapeString(self::getClientIP($ip));
            $wpdb->query("DELETE FROM smis_adm_login_attempt WHERE username = '{$escaped_target}' AND ip = '{$escaped_ip}'");
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Clear failed captcha attempts for this (target, ip) pair.
     */
    public static function recordCaptchaSuccess($wpdb, $target, $ip = null)
    {
        self::recordSuccess($wpdb, $target, $ip, 'captcha:');
    }
}
