<?php

use PHPUnit\Framework\TestCase;

final class MembershipsIntegrationTest extends TestCase {
    private array $created_posts = array();
    private array $created_users = array();

    protected function tearDown(): void {
        foreach ($this->created_posts as $post_id) {
            if (get_post($post_id)) {
                wp_delete_post($post_id, true);
            }
        }

        foreach ($this->created_users as $user_id) {
            if (get_user_by('id', $user_id)) {
                wp_delete_user($user_id);
            }
        }

        parent::tearDown();
    }

    public function test_membership_plan_post_type_is_registered(): void {
        $this->assertTrue(post_type_exists('bluebird_mm_plan'));
    }

    public function test_get_plan_checkout_url_generates_expected_query_args(): void {
        $plan_id = $this->create_published_plan('Integration Monthly Plan');

        $url = bluebird_member_market_get_plan_checkout_url($plan_id, 'stripe', home_url('/plan/'));

        $this->assertNotEmpty($url);
        $query = wp_parse_args((string) parse_url($url, PHP_URL_QUERY));
        $this->assertSame('1', (string) $query['bluebird_member_market_checkout']);
        $this->assertSame('stripe', $query['provider']);
        $this->assertSame((string) $plan_id, (string) $query['plan']);
    }

    public function test_can_user_access_content_requires_membership_when_flagged(): void {
        $post_id = $this->create_published_post('Integration Protected Post');
        update_post_meta($post_id, '_bluebird_member_market_content_access', 'membership');

        $user_id = $this->create_subscriber_user();

        $this->assertFalse(Blue_Bird_Media_Member_Market::can_user_access_content($user_id, $post_id));

        update_user_meta($user_id, '_bluebird_member_market_membership_plan_id', 999);

        $this->assertTrue(Blue_Bird_Media_Member_Market::can_user_access_content($user_id, $post_id));
    }

    public function test_cancel_user_membership_clears_active_meta_for_non_paid_plan(): void {
        $user_id = $this->create_subscriber_user();

        update_user_meta($user_id, '_bluebird_member_market_membership_plan_id', 123);
        update_user_meta($user_id, '_bluebird_member_market_membership_expires_at', gmdate('Y-m-d H:i:s', time() - 3600));

        $result = Blue_Bird_Media_Member_Market::cancel_user_membership($user_id);

        $this->assertIsArray($result);
        $this->assertSame('canceled', $result['status']);
        $this->assertSame('', (string) get_user_meta($user_id, '_bluebird_member_market_membership_plan_id', true));
        $this->assertSame('', (string) get_user_meta($user_id, '_bluebird_member_market_membership_expires_at', true));
    }

    private function create_published_plan(string $title): int {
        $plan_id = wp_insert_post(array(
            'post_type' => 'bluebird_mm_plan',
            'post_title' => $title,
            'post_status' => 'publish',
        ));

        $this->assertIsInt($plan_id);
        $this->assertGreaterThan(0, $plan_id);
        $this->created_posts[] = $plan_id;

        return $plan_id;
    }

    private function create_published_post(string $title): int {
        $post_id = wp_insert_post(array(
            'post_type' => 'post',
            'post_title' => $title,
            'post_status' => 'publish',
        ));

        $this->assertIsInt($post_id);
        $this->assertGreaterThan(0, $post_id);
        $this->created_posts[] = $post_id;

        return $post_id;
    }

    private function create_subscriber_user(): int {
        $username = 'integration_user_' . wp_generate_password(10, false, false);
        $user_id = wp_create_user($username, wp_generate_password(18, true, true), $username . '@example.com');

        $this->assertIsInt($user_id);
        $this->assertGreaterThan(0, $user_id);
        $this->created_users[] = $user_id;

        return $user_id;
    }
}
