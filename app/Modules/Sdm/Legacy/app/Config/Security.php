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
        self::$encryption_key = Env::get('ENCRYPTION_KEY');
        self::$admin_root_nip = Env::get('ADMIN_ROOT_NIP');
        
        // SENSITIVE_FIELDS bisa tetap di kodenya karena bersifat struktural, bukan rahasia akses
        self::$sensitive_fields = ['nik', 'npwp', 'no_rekening', 'bpjs_tk', 'bpjs_kes'];
    }

    // Tetap sediakan konstanta untuk backward compatibility jika memungkinkan,
    // tapi karena Env dinamis, kita pakai static property saja.
    // Update: Saya akan ganti semua referensi ke konstanta ini nanti.
}

// Auto-initialize
Security::init();
