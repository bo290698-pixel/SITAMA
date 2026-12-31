<?php

namespace Config;
use Core\Env;

class Security
{
    /**
     * Master Encryption Key for sensitive data.
     */
    public static $encryption_key;
    public static $admin_root_nip;
    public static $sensitive_fields;

    public static function init()
    {
        self::$encryption_key = Env::get('ENCRYPTION_KEY', 'SIMAKU_DEFAULT_KEY');
        self::$admin_root_nip = Env::get('ADMIN_ROOT_NIP', 'ADMIN-SIMAKU-001');
        self::$sensitive_fields = ['nominal', 'rekening_tujuan', 'catatan_rahasia'];
    }
}

// Auto-initialize
Security::init();
