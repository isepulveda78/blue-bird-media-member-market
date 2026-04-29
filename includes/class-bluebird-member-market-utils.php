<?php

final class Blue_Bird_Media_Member_Market_Utils {
    public static function parse_stripe_signature_header($signature_header) {
        $signature_header = (string) $signature_header;
        $parts = array();

        foreach (explode(',', $signature_header) as $segment) {
            $pair = explode('=', trim($segment), 2);
            if (count($pair) === 2) {
                $parts[$pair[0]] = $pair[1];
            }
        }

        return $parts;
    }

    public static function normalize_webhook_log_entry($entry) {
        if (!is_array($entry)) {
            return array(
                'received_at' => '',
                'provider' => '',
                'event_type' => '',
                'status' => '',
                'error_code' => '',
            );
        }

        return array(
            'received_at' => isset($entry['received_at']) ? (string) $entry['received_at'] : '',
            'provider' => isset($entry['provider']) ? (string) $entry['provider'] : '',
            'event_type' => isset($entry['event_type']) ? (string) $entry['event_type'] : '',
            'status' => isset($entry['status']) ? (string) $entry['status'] : '',
            'error_code' => isset($entry['error_code']) ? (string) $entry['error_code'] : '',
        );
    }
}
