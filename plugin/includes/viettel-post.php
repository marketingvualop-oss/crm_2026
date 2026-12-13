<?php
if (!defined('ABSPATH')) { exit; }

trait VLCRM_Viettel_Post {
    private static function vtp_config(): array {
        $config = get_option(self::VTP_OPTION, []);
        return is_array($config) ? $config : [];
    }

    private static function vtp_status_key(string $cipher): string {
        return 'vlcrm_vtp_test_' . hash('sha256', $cipher);
    }

    private static function vtp_status(): array {
        $config = self::vtp_config();
        $cipher = $config['credentials'] ?? '';
        $test = $cipher !== '' ? get_transient(self::vtp_status_key($cipher)) : false;
        return [
            'configured' => $cipher !== '',
            'last_test' => is_array($test) ? $test : null,
        ];
    }

    private static function vtp_secret(array $config): string {
        $cipher = base64_decode($config['credentials'] ?? '', true);
        self::check(function_exists('openssl_decrypt') && $cipher !== false && strlen($cipher) > 28,
            'Không đọc được token đã lưu. Hãy nhập lại token từ Viettel Post.');
        $secret = openssl_decrypt(substr($cipher, 28), 'aes-256-gcm', hash('sha256', wp_salt('auth'), true),
            OPENSSL_RAW_DATA, substr($cipher, 0, 12), substr($cipher, 12, 16));
        self::check(is_string($secret) && $secret !== '', 'Không đọc được token đã lưu. Hãy nhập lại token từ Viettel Post.');
        return $secret;
    }

    private static function vtp_verify(string $secret): array {
        $response = wp_safe_remote_post(self::VTP_LOGIN, [
            'timeout' => 15,
            'redirection' => 0,
            'sslverify' => true,
            'limit_response_size' => 65536,
            'headers' => ['Content-Type' => 'application/json; charset=UTF-8', 'Accept' => 'application/json'],
            'body' => wp_json_encode(['token' => $secret]),
        ]);
        $success = false;
        if (is_wp_error($response)) {
            $message = 'Máy chủ CRM chưa kết nối được Viettel Post. Thử lại hoặc kiểm tra mạng máy chủ.';
        } else {
            $http = wp_remote_retrieve_response_code($response);
            $payload = json_decode(wp_remote_retrieve_body($response), true);
            $status = (int) ($payload['status'] ?? 0);
            $partner_token = $payload['data']['token'] ?? null;
            $success = $http === 200 && $status === 200 && ($payload['error'] ?? null) === false
                && is_string($partner_token) && trim($partner_token) !== '';
            if ($success) {
                $message = 'Viettel Post đã xác thực token thành công.';
            } elseif ($http === 429 || $status === 429) {
                $message = 'Viettel Post đang giới hạn yêu cầu. Hãy đợi một lúc rồi kiểm tra lại.';
            } elseif ($http >= 500 || $status >= 500) {
                $message = 'Dịch vụ Viettel Post đang gặp lỗi. Hãy thử lại sau.';
            } elseif (in_array($http, [401, 403], true) || in_array($status, [401, 403], true) || ($payload['error'] ?? null) === true) {
                $message = 'Viettel Post chưa chấp nhận token. Hãy sao chép lại token Kết nối CRM và kiểm tra quyền API của tài khoản.';
            } else {
                $message = 'Viettel Post trả phản hồi xác thực không hợp lệ. Hãy thử lại hoặc liên hệ Viettel Post.';
            }
        }
        // Never expose upstream bodies, tokens, or private account data.
        return ['success' => $success, 'message' => $message, 'checked_at' => gmdate('c')];
    }

    public static function vtp_setup($req): array {
        $body = $req->get_json_params();
        $action = $body['action'] ?? '';
        $previous = self::vtp_config();
        $old_cipher = $previous['credentials'] ?? '';

        if ($action === 'disconnect') {
            if ($old_cipher !== '') {
                self::check(delete_option(self::VTP_OPTION), 'Không xóa được token. Tải lại trang rồi kiểm tra.');
                delete_transient(self::vtp_status_key($old_cipher));
            }
            return ['connection' => self::vtp_status(), 'message' => 'Đã xóa token Viettel Post khỏi CRM.'];
        }
        if ($action === 'test') {
            self::check($old_cipher !== '', 'CRM chưa lưu token Viettel Post.');
            $test = self::vtp_verify(self::vtp_secret($previous));
            self::check((self::vtp_config()['credentials'] ?? '') === $old_cipher,
                'Cấu hình kết nối vừa thay đổi. Hãy tải lại trang.');
            set_transient(self::vtp_status_key($old_cipher), $test, 7 * DAY_IN_SECONDS);
            return ['connection' => ['configured' => true, 'last_test' => $test], 'attempt' => $test];
        }

        self::check($action === 'connect', 'Thao tác Viettel Post không hợp lệ.');
        $secret = $body['token'] ?? null;
        self::check(is_string($secret), 'Hãy dán token từ mục Quản lý token của Viettel Post.');
        $secret = trim($secret);
        self::check(preg_match('/\A[!-~]{1,2048}\z/D', $secret) === 1, 'Token trống hoặc chứa ký tự không hợp lệ.');
        $cipher = self::encrypt($secret);
        $test = self::vtp_verify($secret);
        if ($test['success']) {
            self::check((self::vtp_config()['credentials'] ?? '') === $old_cipher,
                'Cấu hình kết nối vừa thay đổi. Hãy tải lại trang.');
            self::check(update_option(self::VTP_OPTION, ['credentials' => $cipher], false),
                'Không lưu được token vào CRM. Hãy thử lại.');
            set_transient(self::vtp_status_key($cipher), $test, 7 * DAY_IN_SECONDS);
            if ($old_cipher !== '') {
                delete_transient(self::vtp_status_key($old_cipher));
            }
        }
        return ['connection' => self::vtp_status(), 'attempt' => $test];
    }
}
