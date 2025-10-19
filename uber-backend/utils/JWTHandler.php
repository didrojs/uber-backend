<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHandler {
    private static $secret_key;
    private static $algorithm = "HS256";
    
    public static function init() {
        self::$secret_key = getenv('JWT_SECRET') ?: "default-secret-key-change-in-production";
    }
    
    public static function generateToken($user_id, $email, $user_type) {
        self::init();
        $issued_at = time();
        $expiration_time = $issued_at + (60 * 60 * 24 * 30);
        
        $payload = array(
            "iat" => $issued_at,
            "exp" => $expiration_time,
            "user_id" => $user_id,
            "email" => $email,
            "user_type" => $user_type
        );
        
        return JWT::encode($payload, self::$secret_key, self::$algorithm);
    }
    
    public static function validateToken($token) {
        self::init();
        try {
            $decoded = JWT::decode($token, new Key(self::$secret_key, self::$algorithm));
            return (array) $decoded;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function getTokenFromHeader() {
        $headers = getallheaders();
        if (isset($headers['Authorization'])) {
            $matches = array();
            preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }
        return null;
    }
}
?>