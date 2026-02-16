<?php

class EIR_REST_API {
    private $plugin_name;
    private $version;
    private $namespace;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->namespace = $plugin_name . '/v1';
    }

    public function register_routes() {
        register_rest_route($this->namespace, '/stats/(?P<post_id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_post_stats'),
            'permission_callback' => '__return_true',
            'args' => array(
                'post_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                )
            )
        ));

        register_rest_route($this->namespace, '/vote', array(
            'methods' => 'POST',
            'callback' => array($this, 'submit_vote'),
            'permission_callback' => '__return_true',
            'args' => array(
                'post_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                ),
                'vote_type' => array(
                    'required' => true,
                    'type' => 'string',
                    'enum' => array('attend', 'not_attend', 'like', 'dislike', 'rating'),
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'vote_value' => array(
                    'required' => false,
                    'type' => 'number',
                    'sanitize_callback' => 'floatval'
                )
            )
        ));

        register_rest_route($this->namespace, '/export', array(
            'methods' => 'GET',
            'callback' => array($this, 'export_data'),
            'permission_callback' => array($this, 'check_admin_permission')
        ));
    }

    public function get_post_stats($request) {
        $post_id = $request['post_id'];
        $public = new EIR_Public($this->plugin_name, $this->version);

        $stats = array(
            'attendance' => $public->get_vote_stats($post_id, 'attend'),
            'likes' => $public->get_vote_stats($post_id, 'like'),
            'ratings' => $public->get_vote_stats($post_id, 'rating')
        );

        return rest_ensure_response($stats);
    }

    public function submit_vote($request) {
        $post_id = $request['post_id'];
        $vote_type = $request['vote_type'];
        $vote_value = $request['vote_value'] ?? 1;

        $public = new EIR_Public($this->plugin_name, $this->version);
        $public->handle_vote_submission();

        return rest_ensure_response(array(
            'success' => true,
            'message' => 'Vote submitted successfully'
        ));
    }

    public function export_data($request) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';

        $data = $wpdb->get_results("SELECT * FROM $table_name");
        
        $filename = 'event-votes-export-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        
        // Headers
        fputcsv($output, array('ID', 'Post ID', 'User IP', 'Vote Type', 'Vote Value', 'Timestamp'));

        // Data
        foreach ($data as $row) {
            fputcsv($output, array(
                $row->id,
                $row->post_id,
                $row->user_ip,
                $row->vote_type,
                $row->vote_value,
                $row->timestamp
            ));
        }

        fclose($output);
        exit;
    }

    public function check_admin_permission() {
        return current_user_can('manage_options');
    }
} 