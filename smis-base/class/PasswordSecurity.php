<?php

/**
 * Shared password generation, hashing, verification, and lazy migration.
 *
 * Existing installations must widen smis_adm_user.password manually before
 * modern hashes can be written. This class never alters the database schema.
 */
class PasswordSecurity
{
    const TEMPORARY_PASSWORD_LENGTH = 16;
    const REQUIRED_COLUMN_LENGTH = 255;

    public static function generateTemporaryPassword($length = self::TEMPORARY_PASSWORD_LENGTH)
    {
        $length = max(12, (int) $length);
        $groups = array(
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnopqrstuvwxyz',
            '23456789',
            '-_@#!'
        );
        $characters = array();
        foreach ($groups as $group) {
            $characters[] = $group[random_int(0, strlen($group) - 1)];
        }
        $all = implode('', $groups);
        while (count($characters) < $length) {
            $characters[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($characters) - 1; $i > 0; $i--) {
            $swap = random_int(0, $i);
            $value = $characters[$i];
            $characters[$i] = $characters[$swap];
            $characters[$swap] = $value;
        }
        return implode('', $characters);
    }

    public static function isLegacyMD5($hash)
    {
        return is_string($hash) && preg_match('/^[a-f0-9]{32}$/i', $hash) === 1;
    }

    public static function verify($password, $storedHash)
    {
        if (self::isLegacyMD5($storedHash)) {
            return hash_equals(strtolower($storedHash), md5((string) $password));
        }
        return password_verify((string) $password, (string) $storedHash);
    }

    public static function hash($password)
    {
        $hash = password_hash((string) $password, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new RuntimeException('Unable to create a secure password hash.');
        }
        return $hash;
    }

    public static function getPasswordColumnLength($wpdb)
    {
        $column = $wpdb->get_row("SHOW COLUMNS FROM smis_adm_user LIKE 'password'");
        if ($column === null) {
            return 0;
        }
        $row = (array) $column;
        $type = isset($row['Type']) ? $row['Type'] : (isset($row['type']) ? $row['type'] : '');
        if (preg_match('/^(?:var)?char\((\d+)\)/i', $type, $matches)) {
            return (int) $matches[1];
        }
        if (preg_match('/(?:text|blob)/i', $type)) {
            return PHP_INT_MAX;
        }
        return 0;
    }

    public static function canStoreModernHash($wpdb)
    {
        return self::getPasswordColumnLength($wpdb) >= self::REQUIRED_COLUMN_LENGTH;
    }

    public static function hashForDatabase($wpdb, $password)
    {
        if (!self::canStoreModernHash($wpdb)) {
            throw new RuntimeException(
                'Password column is not ready. Change smis_adm_user.password to VARCHAR(255), then try again.'
            );
        }
        return self::hash($password);
    }

    public static function rehashAfterSuccessfulLogin($wpdb, $userId, $password, $storedHash)
    {
        $needsRehash = self::isLegacyMD5($storedHash);
        if (!$needsRehash && password_get_info((string) $storedHash)['algo'] !== 0) {
            $needsRehash = password_needs_rehash((string) $storedHash, PASSWORD_DEFAULT);
        }
        if (!$needsRehash || !self::canStoreModernHash($wpdb)) {
            return false;
        }
        $hash = self::hash($password);
        $id = $wpdb->escapeString((string) $userId);
        $old = $wpdb->escapeString((string) $storedHash);
        $new = $wpdb->escapeString($hash);
        return $wpdb->query(
            "UPDATE smis_adm_user SET password='".$new."', last_change=CURRENT_TIMESTAMP() " .
            "WHERE id='".$id."' AND password='".$old."'"
        ) !== false;
    }
}

