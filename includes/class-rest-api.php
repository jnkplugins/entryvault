<?php
namespace EntryVault;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom-table data layer; direct $wpdb is required, results cached where practical.

class REST_API {

    private const NS = 'entryvault/v1';

    public function register_routes(): void {
        register_rest_route( self::NS, '/board/(?P<pipeline_id>\d+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'get_board' ],
            'permission_callback' => [ $this, 'can_view_board' ],
            'args'                => [
                'pipeline_id' => [ 'type' => 'integer', 'required' => true ],
                'q'           => [ 'type' => 'string', 'required' => false ],
                'stage_id'    => [ 'type' => 'integer', 'required' => false ],
                'offset'      => [ 'type' => 'integer', 'required' => false, 'minimum' => 0 ],
                'per_stage'   => [ 'type' => 'integer', 'required' => false, 'minimum' => 1, 'maximum' => 200 ],
                'starred'     => [ 'type' => 'boolean', 'required' => false ],
                'unread'      => [ 'type' => 'boolean', 'required' => false ],
            ],
        ] );

        // Star and read state of one entry (shared by everyone on the site).
        register_rest_route( self::NS, '/submissions/(?P<id>\d+)/flags', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'set_flags' ],
            'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
            'args'                => [
                'id'      => [ 'type' => 'integer', 'required' => true ],
                'starred' => [ 'type' => 'boolean', 'required' => false ],
                'read'    => [ 'type' => 'boolean', 'required' => false ],
            ],
        ] );

        register_rest_route( self::NS, '/pipelines', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'list_pipelines' ],
            'permission_callback' => [ Capabilities::class, 'current_user_has_pipeline_access' ],
        ] );

        register_rest_route( self::NS, '/submissions', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'list_submissions' ],
            'permission_callback' => [ $this, 'can_manage' ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'get_submission' ],
            'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
            'args'                => [ 'id' => [ 'type' => 'integer', 'required' => true ] ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)/notes', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'add_note' ],
                'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
                'args'                => [
                    'id'        => [ 'type' => 'integer', 'required' => true ],
                    'body'      => [ 'type' => 'string',  'required' => true ],
                    'parent_id' => [ 'type' => 'integer', 'required' => false ],
                ],
            ],
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'list_notes' ],
                'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
                'args'                => [
                    'id' => [ 'type' => 'integer', 'required' => true ],
                ],
            ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)/notes/(?P<note_id>\d+)', [
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => [ $this, 'delete_note' ],
            'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
            'args'                => [
                'id'      => [ 'type' => 'integer', 'required' => true ],
                'note_id' => [ 'type' => 'integer', 'required' => true ],
            ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)/move', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'move_submission' ],
            'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
            'args'                => [
                'id'       => [ 'type' => 'integer', 'required' => true ],
                'stage_id' => [ 'type' => 'integer', 'required' => true ],
            ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)', [
            'methods'             => 'PATCH',
            'callback'            => [ $this, 'patch_submission' ],
            'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
            'args'                => [ 'id' => [ 'type' => 'integer', 'required' => true ] ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)/email', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'send_submission_email' ],
            'permission_callback' => [ Capabilities::class, 'request_can_view_submission' ],
            'args'                => [ 'id' => [ 'type' => 'integer', 'required' => true ] ],
        ] );

        register_rest_route( self::NS, '/submissions/export.csv', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'export_submissions_csv' ],
            'permission_callback' => [ $this, 'can_manage' ],
        ] );

        register_rest_route( self::NS, '/submissions/(?P<id>\d+)/emails', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'list_submission_emails' ],
            'permission_callback' => [ $this, 'can_view_submission_emails' ],
            'args'                => [ 'id' => [ 'type' => 'integer', 'required' => true ] ],
        ] );

        register_rest_route( self::NS, '/owners', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'list_owners' ],
            'permission_callback' => [ Capabilities::class, 'current_user_has_pipeline_access' ],
        ] );

        register_rest_route( self::NS, '/pipelines/(?P<id>\d+)/seen', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'mark_pipeline_seen' ],
            'permission_callback' => [ $this, 'can_view_pipeline_id' ],
            'args'                => [ 'id' => [ 'type' => 'integer', 'required' => true ] ],
        ] );
    }

    /**
     * Permission callback for /board/{pipeline_id}: gate by per-pipeline view cap.
     */
    public function can_view_board( $req ): bool {
        $pipeline_id = 0;
        if ( is_object( $req ) && method_exists( $req, 'get_param' ) ) {
            $pipeline_id = (int) $req->get_param( 'pipeline_id' );
        } elseif ( is_array( $req ) && isset( $req['pipeline_id'] ) ) {
            $pipeline_id = (int) $req['pipeline_id'];
        }
        if ( ! Capabilities::current_user_can_view_pipeline( $pipeline_id ) ) {
            return false;
        }
        return true;
    }

    /**
     * Permission callback for /pipelines/{id}/seen: the same per-pipeline view
     * check as the board, keyed on the `id` route param.
     */
    public function can_view_pipeline_id( $req ): bool {
        if ( Capabilities::current_user_can_manage() ) {
            return true;
        }
        $pipeline_id = is_object( $req ) && method_exists( $req, 'get_param' ) ? (int) $req->get_param( 'id' ) : 0;
        return Capabilities::current_user_can_view_pipeline( $pipeline_id );
    }

    public function can_edit(): bool {
        return Capabilities::current_user_can_manage();
    }

    public function can_manage(): bool {
        return Capabilities::current_user_can_manage();
    }

    public function list_pipelines(): WP_REST_Response {
        global $wpdb;
        $pipelines = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM %i ORDER BY is_default DESC, id ASC",
            $wpdb->prefix . 'entryvault_pipelines'
        ), ARRAY_A );
        // A user granted specific pipelines sees only those. Managers see all.
        if ( ! Capabilities::current_user_can_manage() ) {
            $viewable  = Capabilities::viewable_pipeline_ids_for_current_user();
            $pipelines = array_values( array_filter( (array) $pipelines, static function ( $p ) use ( $viewable ) {
                return in_array( (int) $p['id'], $viewable, true );
            } ) );
        }
        // Open cards per pipeline, so an empty board can say where the cards are
        // instead of telling the owner to submit a form.
        $counts = [];
        foreach ( (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT pipeline_id, COUNT(*) AS n FROM %i WHERE status = 'open' GROUP BY pipeline_id",
            $wpdb->prefix . 'entryvault_submissions'
        ), ARRAY_A ) as $row ) {
            $counts[ (int) $row['pipeline_id'] ] = (int) $row['n'];
        }
        $unread = Entry_Flags::unread_by_pipeline();
        foreach ( $pipelines as &$p ) {
            $p['open_count']   = $counts[ (int) $p['id'] ] ?? 0;
            $p['unread_count'] = $unread[ (int) $p['id'] ] ?? 0;
            $p['name']       = Default_Names::label( $p['name'] ?? '' );
            $p['stages']     = Default_Names::label_rows( $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}entryvault_stages WHERE pipeline_id = %d ORDER BY position ASC, id ASC",
                $p['id']
            ), ARRAY_A ) );
        }
        return self::envelope( $pipelines );
    }

    public function get_board( WP_REST_Request $req ): WP_REST_Response {
        global $wpdb;
        $pipeline_id = (int) $req['pipeline_id'];

        $pipeline = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}entryvault_pipelines WHERE id = %d",
            $pipeline_id
        ), ARRAY_A );
        if ( ! $pipeline ) {
            return self::envelope( null, [ 'pipeline_not_found' ], 404 );
        }
        $pipeline['name'] = Default_Names::label( $pipeline['name'] ?? '' );

        $stages = Default_Names::label_rows( $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}entryvault_stages WHERE pipeline_id = %d ORDER BY position ASC, id ASC",
            $pipeline_id
        ), ARRAY_A ) );

        // Optional owner filter (single id or array via ?owner_id[]=).
        $owner_filter = self::parse_owner_filter( $req );

        // A column showed at most the 50 most recently touched cards and said "50",
        // so on a busy pipeline (or after a Backfill, which touches every imported
        // row) real new leads fell off the board, and the search only looked at the
        // cards already loaded. Each stage now carries its full count, newest
        // submissions come first, the search runs here, and ?stage_id + ?offset
        // loads the next page of one column.
        $per_stage   = max( 1, min( 200, (int) ( $req->get_param( 'per_stage' ) ?: 50 ) ) );
        $offset      = max( 0, (int) $req->get_param( 'offset' ) );
        $only_stage  = (int) $req->get_param( 'stage_id' );
        $search      = trim( (string) $req->get_param( 'q' ) );
        if ( $only_stage > 0 ) {
            $stages = array_values( array_filter( (array) $stages, static fn( $s ) => (int) $s['id'] === $only_stage ) );
        }

        $extra_sql    = '';
        $extra_params = [];
        if ( ! empty( $owner_filter['ids'] ) || $owner_filter['unassigned'] ) {
            $clauses = [];
            if ( ! empty( $owner_filter['ids'] ) ) {
                $ids          = array_map( 'intval', $owner_filter['ids'] );
                $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
                $clauses[]    = "owner_user_id IN ({$placeholders})";
                $extra_params = $ids;
            }
            if ( $owner_filter['unassigned'] ) {
                $clauses[] = 'owner_user_id IS NULL';
            }
            $extra_sql = ' AND (' . implode( ' OR ', $clauses ) . ')';
        }
        if ( '' !== $search ) {
            [ $t_sql, $t_params ] = Submission_Store::search_match( 'title', $search );
            [ $e_sql, $e_params ] = Submission_Store::search_match( 'email', $search );
            $extra_sql .= " AND ({$t_sql} OR {$e_sql})";
            array_push( $extra_params, ...$t_params, ...$e_params );
        }
        if ( rest_sanitize_boolean( $req->get_param( 'starred' ) ) ) {
            $extra_sql .= ' AND is_starred = 1';
        }
        if ( rest_sanitize_boolean( $req->get_param( 'unread' ) ) ) {
            $extra_sql .= ' AND read_at IS NULL';
        }
        /**
         * Filter extra WHERE fragments for the board's cards (not the unread
         * header counts). Each entry is [ 'sql' => 'col = %s', 'params' => [ 'v' ] ].
         *
         * @param array           $extra       Empty by default.
         * @param WP_REST_Request $req         The board request.
         * @param int             $pipeline_id Pipeline id.
         */
        foreach ( (array) apply_filters( 'entryvault_board_where', [], $req, $pipeline_id ) as $fragment ) {
            if ( empty( $fragment['sql'] ) || ! is_string( $fragment['sql'] ) ) {
                continue;
            }
            $extra_sql .= ' AND (' . $fragment['sql'] . ')';
            foreach ( (array) ( $fragment['params'] ?? [] ) as $value ) {
                $extra_params[] = $value;
            }
        }

        foreach ( $stages as &$stage ) {
            $base = [ $wpdb->prefix . 'entryvault_submissions', $pipeline_id, (int) $stage['id'] ];

            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $extra_sql is a static SQL fragment holding only %d/%s placeholders; %i identifier and all values are bound via prepare().
            $total = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM %i
                  WHERE pipeline_id = %d AND stage_id = %d AND status = 'open'{$extra_sql}",
                array_merge( $base, $extra_params )
            ) );
            // Unread in this column, whatever the filters (the column header count).
            $unread = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM %i
                  WHERE pipeline_id = %d AND stage_id = %d AND status = 'open' AND read_at IS NULL",
                $base
            ) );
            $cards = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, title, email, source_plugin, owner_user_id, is_starred, read_at, created_at, updated_at
                   FROM %i
                  WHERE pipeline_id = %d AND stage_id = %d AND status = 'open'{$extra_sql}
               ORDER BY created_at DESC, id DESC
                  LIMIT %d OFFSET %d",
                array_merge( $base, $extra_params, [ $per_stage, $offset ] )
            ), ARRAY_A );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter

            if ( is_array( $cards ) ) {
                $past = self::past_entry_ids( array_map( 'intval', array_column( $cards, 'id' ) ) );
                foreach ( $cards as &$card ) {
                    // Site time in created_at / updated_at as before; the board
                    // reads the *_gmt twins.
                    $card                 = Dates::outward( $card, [ 'created_at', 'updated_at' ] );
                    // Past entries are old news: the board gives them no NEW badge.
                    $card['is_past']      = isset( $past[ (int) $card['id'] ] );
                    $card['tags']         = Tag_Manager::for_submission( (int) $card['id'] );
                    $card['source_label'] = Sources::label( (string) ( $card['source_plugin'] ?? '' ) );
                    $card                 = array_merge( $card, Entry_Flags::of( $card ) );
                    unset( $card['read_at'] );
                    /**
                     * Filter one board card before it is sent to the board.
                     *
                     * @param array $card Card fields.
                     */
                    $card = (array) apply_filters( 'entryvault_board_card', $card );
                }
                unset( $card );
            } else {
                $cards = [];
            }
            $stage['cards']  = $cards;
            $stage['total']  = $total;
            $stage['unread'] = $unread;
            $stage['offset'] = $offset;
        }
        unset( $stage );

        $user_id   = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
        $last_seen = '';
        if ( $user_id > 0 && function_exists( 'get_user_meta' ) ) {
            $last_seen = (string) get_user_meta( $user_id, 'entryvault_kanban_seen_' . $pipeline_id, true );
        }

        // last_seen is stored in UTC (1.17.0); last_seen stays the site's clock.
        return self::envelope( [
            'pipeline'      => $pipeline,
            'stages'        => $stages,
            'last_seen'     => '' === $last_seen ? '' : Dates::to_site( $last_seen ),
            'last_seen_gmt' => $last_seen,
        ] );
    }

    /**
     * Which of these entries came in through Past entries (their "created"
     * timeline event carries past: 1).
     *
     * @param int[] $ids
     * @return array<int,true>
     */
    public static function past_entry_ids( array $ids ): array {
        global $wpdb;
        $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
        if ( ! $ids ) {
            return [];
        }
        $in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- $in holds only %d placeholders; custom table.
        $rows = $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT submission_id FROM {$wpdb->prefix}entryvault_timeline
              WHERE type = 'status' AND submission_id IN ($in) AND data LIKE %s",
            array_merge( $ids, [ '%' . $wpdb->esc_like( '"past":1' ) . '%' ] )
        ) );
        return array_fill_keys( array_map( 'intval', (array) $rows ), true );
    }

    public function mark_pipeline_seen( WP_REST_Request $req ): WP_REST_Response {
        $pipeline_id = (int) $req['id'];
        if ( $pipeline_id <= 0 ) {
            return self::envelope( null, [ 'invalid_pipeline' ], 400 );
        }
        $user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
        if ( $user_id <= 0 ) {
            return self::envelope( null, [ 'not_logged_in' ], 401 );
        }
        $now = current_time( 'mysql', true );
        if ( function_exists( 'update_user_meta' ) ) {
            update_user_meta( $user_id, 'entryvault_kanban_seen_' . $pipeline_id, $now );
        }
        return self::envelope( [ 'pipeline_id' => $pipeline_id, 'last_seen' => Dates::to_site( $now ), 'last_seen_gmt' => $now ] );
    }

    /**
     * Parse owner_id query param into ids[] + unassigned flag.
     * Accepts: ?owner_id=5  | ?owner_id[]=5&owner_id[]=7  | "0" or "unassigned" => unassigned bucket.
     */
    private static function parse_owner_filter( WP_REST_Request $req ): array {
        $raw = $req->get_param( 'owner_id' );
        $ids = [];
        $unassigned = false;
        if ( $raw === null || $raw === '' ) {
            return [ 'ids' => $ids, 'unassigned' => $unassigned ];
        }
        $values = is_array( $raw ) ? $raw : [ $raw ];
        foreach ( $values as $v ) {
            if ( $v === 'unassigned' || (string) $v === '0' ) {
                $unassigned = true;
                continue;
            }
            $iv = (int) $v;
            if ( $iv > 0 ) {
                $ids[] = $iv;
            }
        }
        $ids = array_values( array_unique( $ids ) );
        return [ 'ids' => $ids, 'unassigned' => $unassigned ];
    }

    public function list_submissions( WP_REST_Request $req ): WP_REST_Response {
        global $wpdb;
        $pipeline_id = (int) $req->get_param( 'pipeline_id' );
        if ( $pipeline_id > 0 ) {
            if ( ! Capabilities::current_user_can_view_pipeline( $pipeline_id ) ) {
                return self::envelope( null, [ 'forbidden' ], 403 );
            }
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, source_plugin, source_form_id, pipeline_id, stage_id, title, email, status, created_at
                   FROM {$wpdb->prefix}entryvault_submissions
                  WHERE pipeline_id = %d
                  ORDER BY created_at DESC LIMIT 100",
                $pipeline_id
            ), ARRAY_A );
        } else {
            $viewable = Capabilities::viewable_pipeline_ids_for_current_user();
            if ( empty( $viewable ) ) {
                return self::envelope( [] );
            }
            $placeholders = implode( ',', array_fill( 0, count( $viewable ), '%d' ) );
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $placeholders is a runtime-built list of %d; %i identifier and all values are bound via prepare().
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, source_plugin, source_form_id, pipeline_id, stage_id, title, email, status, created_at
                   FROM %i
                  WHERE pipeline_id IN ({$placeholders})
                  ORDER BY created_at DESC LIMIT 100",
                array_merge( [ $wpdb->prefix . 'entryvault_submissions' ], $viewable )
            ), ARRAY_A );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        }
        $rows = array_map( static fn( $r ) => Dates::outward( (array) $r, [ 'created_at' ] ), (array) $rows );
        return self::envelope( $rows );
    }

    public function get_submission( WP_REST_Request $req ): WP_REST_Response {
        global $wpdb;
        $id = (int) $req['id'];

        $row = Submission_Store::get( $id );
        if ( ! $row ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }
        $manager = Capabilities::current_user_can_manage();

        $fields = $wpdb->get_results( $wpdb->prepare(
            "SELECT field_key, field_label, field_type, value, is_stale
               FROM {$wpdb->prefix}entryvault_submission_data
              WHERE submission_id = %d ORDER BY id ASC",
            $id
        ), ARRAY_A );
        if ( is_array( $fields ) ) {
            foreach ( $fields as &$f_row ) {
                $f_row['is_stale'] = (int) ( $f_row['is_stale'] ?? 0 );
                // Uploads as links and thumbnails; files kept off the public web
                // go through the authenticated File_Links route.
                $files = File_Links::for_field( $row, $f_row );
                if ( $files ) {
                    $f_row['files'] = $files;
                }
                // Stored JSON (checkbox lists, file objects with a server path)
                // reads as text, and a path is never sent to the browser.
                $f_row['value'] = Field_Values::screen( $f_row['value'] ?? '', (string) ( $f_row['field_type'] ?? '' ) );
            }
            unset( $f_row );
        }

        // A stage move is now one 'stage_changed' row. Installs from before that
        // change hold a 'stage_change' twin for every move; hide those so old
        // moves are not listed twice.
        $timeline = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, type, data, meta, user_id, created_at
               FROM {$wpdb->prefix}entryvault_timeline
              WHERE submission_id = %d AND type != 'stage_change'
              ORDER BY created_at DESC, id DESC LIMIT 100",
            $id
        ), ARRAY_A );
        foreach ( $timeline as &$t ) {
            $t['data'] = $t['data'] ? json_decode( $t['data'], true ) : null;
            $meta      = ! empty( $t['meta'] ) ? json_decode( (string) $t['meta'], true ) : null;
            unset( $t['meta'] );
            // A deleted note showed "[deleted]" under Notes while its full text
            // stayed readable here on the Timeline tab.
            if ( 'note' === $t['type'] && is_array( $meta ) && ! empty( $meta['deleted_at'] ) ) {
                $t['data']    = [ 'deleted' => true ];
                $t['deleted'] = true;
            }
            // Every row carries a readable sentence so the panel never has to
            // print a raw payload (stage ids, approval/edit JSON, …).
            $t['summary'] = Timeline::summary( $t );
            if ( ! $manager && is_array( $t['data'] ) ) {
                unset( $t['data']['token'] );
            }
            $t            = Dates::outward( $t, [ 'created_at' ] );
        }
        unset( $t );

        $stage = $wpdb->get_row( $wpdb->prepare(
            "SELECT id, name, color, position FROM {$wpdb->prefix}entryvault_stages WHERE id = %d",
            (int) $row['stage_id']
        ), ARRAY_A );
        if ( is_array( $stage ) ) {
            $stage['name'] = Default_Names::label( $stage['name'] ?? '' );
        }

        $tags = Tag_Manager::for_submission( $id );

        $row['source_label']      = Sources::label( (string) ( $row['source_plugin'] ?? '' ) );
        $row['source_form_title'] = Sources::form_title( (string) ( $row['source_plugin'] ?? '' ), (int) ( $row['source_form_id'] ?? 0 ) );

        $row = array_merge( $row, Entry_Flags::of( $row ) );
        // The reply token routes mail into this entry's thread: only managers
        // get it, as before. Nothing on the board needs it.
        if ( ! $manager ) {
            unset( $row['reply_token'] );
        }
        $detail = [
            'submission' => Dates::outward( $row, [ 'created_at', 'updated_at' ] ),
            'stage'      => $stage,
            'fields'     => $fields,
            'timeline'   => $timeline,
            'tags'       => $tags,
        ];

        /**
         * Filter the entry detail payload served to the detail panel.
         *
         * @param array $detail Payload keys: submission, stage, fields, timeline, tags.
         * @param int   $id     Submission ID.
         */
        $detail = apply_filters( 'entryvault_submission_detail', $detail, $id );

        return self::envelope( $detail );
    }

    public function add_note( WP_REST_Request $req ): WP_REST_Response {
        global $wpdb;
        $id     = (int) $req['id'];
        $params = self::read_params( $req );
        $body   = isset( $params['body'] ) ? trim( (string) $params['body'] ) : '';
        if ( $body === '' ) {
            return self::envelope( null, [ 'empty_note' ], 400 );
        }
        if ( ! Submission_Store::get( $id ) ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }

        $parent_id = isset( $params['parent_id'] ) ? (int) $params['parent_id'] : 0;
        if ( $parent_id > 0 ) {
            $parent = Timeline::get( $parent_id );
            if ( ! $parent
                || (int) ( $parent['submission_id'] ?? 0 ) !== $id
                || (string) ( $parent['type'] ?? '' ) !== 'note'
            ) {
                return self::envelope( null, [ 'invalid_parent' ], 400 );
            }
        } else {
            $parent_id = 0;
        }

        $user_id  = (int) ( function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0 );
        $entry_id = Timeline::log(
            $id,
            'note',
            $user_id ?: null,
            [ 'body' => $body ],
            $parent_id ?: null,
            [ 'user_id' => $user_id ]
        );

        /**
         * A team note was added to an entry from the panel.
         *
         * @param int    $id       Submission id.
         * @param int    $entry_id Timeline row id of the note.
         * @param int    $user_id  Author.
         * @param string $body     Note text.
         */
        do_action( 'entryvault_note_added', $id, $entry_id, $user_id, $body );

        $row = Timeline::get( $entry_id );
        return self::envelope( Dates::outward( [
            'id'            => $entry_id,
            'submission_id' => $id,
            'parent_id'     => $parent_id ?: null,
            'user_id'       => $user_id ?: null,
            'data'          => [ 'body' => $body ],
            'meta'          => [ 'user_id' => $user_id ],
            'created_at'    => $row['created_at'] ?? null,
        ], [ 'created_at' ] ) );
    }

    /**
     * GET /submissions/{id}/notes — list note timeline rows ordered ASC.
     */
    public function list_notes( WP_REST_Request $req ): WP_REST_Response {
        global $wpdb;
        $id = (int) $req['id'];
        if ( ! Submission_Store::get( $id ) ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, submission_id, parent_id, user_id, data, meta, created_at
               FROM {$wpdb->prefix}entryvault_timeline
              WHERE submission_id = %d AND type = 'note'
           ORDER BY created_at ASC, id ASC",
            $id
        ), ARRAY_A );
        if ( ! is_array( $rows ) ) {
            $rows = [];
        }
        $out = [];
        foreach ( $rows as $row ) {
            $data = isset( $row['data'] ) && $row['data'] ? json_decode( (string) $row['data'], true ) : null;
            $meta = isset( $row['meta'] ) && $row['meta'] ? json_decode( (string) $row['meta'], true ) : null;
            // Deleting a note only stamps deleted_at, and the API kept serving the
            // full text. Keep the row (replies hang off it) but not its body.
            if ( is_array( $meta ) && ! empty( $meta['deleted_at'] ) ) {
                $data = [ 'body' => '', 'deleted' => true ];
            }
            $item = Dates::outward( [
                'id'            => (int) ( $row['id'] ?? 0 ),
                'submission_id' => (int) ( $row['submission_id'] ?? 0 ),
                'parent_id'     => isset( $row['parent_id'] ) && $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
                'user_id'       => isset( $row['user_id'] ) && $row['user_id'] !== null ? (int) $row['user_id'] : null,
                'data'          => $data,
                'meta'          => $meta,
                'created_at'    => (string) ( $row['created_at'] ?? '' ),
            ], [ 'created_at' ] );
            /**
             * One note as the board receives it. Extensions add what their own
             * notes carry (an email draft the board can offer to send, ...).
             *
             * @param array      $item The note.
             * @param array|null $meta Its stored meta.
             */
            $out[] = (array) apply_filters( 'entryvault_rest_note', $item, $meta );
        }
        return self::envelope( $out );
    }

    /**
     * DELETE /submissions/{id}/notes/{note_id} — soft-delete a note by stamping
     * meta.deleted_at. Author or admin only.
     */
    public function delete_note( WP_REST_Request $req ): WP_REST_Response {
        $id      = (int) $req['id'];
        $note_id = (int) $req['note_id'];
        if ( ! Submission_Store::get( $id ) ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }
        $row = Timeline::get( $note_id );
        if ( ! $row
            || (int) ( $row['submission_id'] ?? 0 ) !== $id
            || (string) ( $row['type'] ?? '' ) !== 'note'
        ) {
            return self::envelope( null, [ 'note_not_found' ], 404 );
        }

        $meta = [];
        if ( isset( $row['meta'] ) && $row['meta'] ) {
            $decoded = json_decode( (string) $row['meta'], true );
            if ( is_array( $decoded ) ) {
                $meta = $decoded;
            }
        }
        $author_id  = (int) ( $meta['user_id'] ?? ( $row['user_id'] ?? 0 ) );
        $current_id = (int) ( function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0 );
        $is_admin   = function_exists( 'current_user_can' ) ? current_user_can( 'manage_options' ) : false;

        if ( ! $is_admin && ( $current_id <= 0 || $current_id !== $author_id ) ) {
            return self::envelope( null, [ 'forbidden' ], 403 );
        }

        $meta['deleted_at']    = current_time( 'mysql', true );
        $meta['deleted_by']    = $current_id ?: null;
        Timeline::update_meta( $note_id, $meta );

        return self::envelope( Dates::outward( [
            'id'         => $note_id,
            'deleted_at' => $meta['deleted_at'],
        ], [ 'deleted_at' ] ) );
    }

    /** POST /submissions/{id}/flags {starred?, read?} */
    public function set_flags( WP_REST_Request $req ): WP_REST_Response {
        $id  = (int) $req['id'];
        $row = Submission_Store::get( $id );
        if ( ! $row ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }
        $params = self::read_params( $req );
        if ( array_key_exists( 'starred', $params ) ) {
            Entry_Flags::set_starred( $id, rest_sanitize_boolean( $params['starred'] ) );
        }
        if ( array_key_exists( 'read', $params ) ) {
            $read = rest_sanitize_boolean( $params['read'] );
            // Opening an entry again keeps the first read time.
            if ( ! $read || empty( $row['read_at'] ) ) {
                Entry_Flags::set_read( $id, $read );
            }
        }
        $row = (array) Submission_Store::get( $id );
        return self::envelope( array_merge( [ 'id' => $id ], Entry_Flags::of( $row ) ) );
    }

    public function move_submission( WP_REST_Request $req ): WP_REST_Response {
        $id       = (int) $req['id'];
        $stage_id = (int) $req['stage_id'];
        $ok       = Submission_Store::move( $id, $stage_id, get_current_user_id() );
        if ( ! $ok ) {
            return self::envelope( null, [ 'move_failed' ], 400 );
        }
        return self::envelope( [ 'id' => $id, 'stage_id' => $stage_id ] );
    }

    public function patch_submission( WP_REST_Request $req ): WP_REST_Response {
        $id     = (int) $req['id'];
        $params = self::read_params( $req );

        $existing = Submission_Store::get( $id );
        if ( ! $existing ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }

        // Stage change is routed through Submission_Store::move().
        if ( array_key_exists( 'stage_id', $params ) ) {
            $stage_id = (int) $params['stage_id'];
            if ( $stage_id > 0 && $stage_id !== (int) $existing['stage_id'] ) {
                $ok = Submission_Store::move( $id, $stage_id, get_current_user_id() );
                if ( ! $ok ) {
                    return self::envelope( null, [ 'move_failed' ], 400 );
                }
            }
        }

        // Whitelisted column updates go through update().
        $update_args = [];
        if ( array_key_exists( 'title', $params ) ) {
            $update_args['title'] = sanitize_text_field( (string) $params['title'] );
        }
        if ( array_key_exists( 'owner_id', $params ) ) {
            $update_args['owner_id'] = $params['owner_id'];
        }
        if ( ! empty( $update_args ) ) {
            $result = Submission_Store::update( $id, $update_args );
            if ( is_wp_error( $result ) ) {
                return self::envelope( null, [ [
                    'code'    => $result->get_error_code(),
                    'message' => $result->get_error_message(),
                ] ], 400 );
            }
        }

        // Owner changes from the detail panel saved the owner but left no trace on
        // the timeline, while the same change made in bulk did. Record it here the
        // same way bulk assignment does.
        if ( array_key_exists( 'owner_id', $update_args ) ) {
            $previous = isset( $existing['owner_user_id'] ) && null !== $existing['owner_user_id'] && (int) $existing['owner_user_id'] > 0
                ? (int) $existing['owner_user_id']
                : null;
            $next = ( null === $update_args['owner_id'] || '' === $update_args['owner_id'] || (int) $update_args['owner_id'] <= 0 )
                ? null
                : (int) $update_args['owner_id'];
            if ( $previous !== $next ) {
                $actor = (int) get_current_user_id();
                if ( null === $next ) {
                    Timeline::log( $id, 'owner_unassigned', $actor ?: null, [ 'from' => $previous ] );
                } else {
                    Timeline::log( $id, 'owner_assigned', $actor ?: null, [ 'from' => $previous, 'to' => $next ] );
                }
                do_action( 'entryvault_submission_assigned', $id, $next, $previous );
            }
        }

        $row = Submission_Store::get( $id );
        return self::envelope( [ 'submission' => is_array( $row ) ? Dates::outward( $row, [ 'created_at', 'updated_at' ] ) : $row ] );
    }

    public function send_submission_email( WP_REST_Request $req ): WP_REST_Response {
        $id     = (int) $req['id'];
        $params = self::read_params( $req );

        if ( ! Submission_Store::get( $id ) ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }

        $to      = isset( $params['to'] ) ? sanitize_email( (string) $params['to'] ) : '';
        $subject = isset( $params['subject'] ) ? sanitize_text_field( (string) $params['subject'] ) : '';
        $body    = isset( $params['body'] ) ? (string) $params['body'] : '';
        $html    = ! empty( $params['html'] );

        if ( ! $to || ! is_email( $to ) ) {
            return self::envelope( null, [ 'invalid_to' ], 400 );
        }
        if ( $subject === '' ) {
            return self::envelope( null, [ 'invalid_subject' ], 400 );
        }
        // An HTML body keeps only the tags a post may hold, less form controls
        // (no scripts, event attributes or forms asking for a password),
        // whoever sends it.
        if ( $html ) {
            $allowed = wp_kses_allowed_html( 'post' );
            foreach ( [ 'form', 'input', 'button', 'select', 'option', 'optgroup', 'textarea', 'fieldset', 'legend', 'label' ] as $tag ) {
                unset( $allowed[ $tag ] );
            }
            $body = wp_kses( $body, $allowed );
        }
        if ( trim( $body ) === '' ) {
            return self::envelope( null, [ 'invalid_body' ], 400 );
        }
        // Someone granted only some boards answers the person the entry is
        // from; they cannot use the site to email any address they like.
        if ( ! Capabilities::current_user_can_manage() && ! in_array( strtolower( $to ), self::reply_addresses( $id ), true ) ) {
            return self::envelope( [
                'sent'   => false,
                'reason' => __( 'You can only email the address this entry came from. Ask an EntryVault manager to write to anyone else.', 'entryvault' ),
            ], [ 'recipient_not_allowed' ], 403 );
        }

        $sent = Email_Sender::send( $id, $to, $subject, $body, [ 'html' => $html ] );
        if ( ! $sent ) {
            // Say why: "Could not send the email." alone gave the owner nothing to fix.
            return self::envelope( [ 'sent' => false, 'reason' => Email_Sender::last_error() ], [ 'send_failed' ], 500 );
        }
        return self::envelope( [ 'sent' => true ] );
    }

    /**
     * The addresses someone granted only some boards may email about an entry:
     * its email, and any email the form sent in its fields.
     *
     * A field value counts as the form sent it, or as an EntryVault manager last
     * corrected it. A quick edit by anyone else does not count: whoever can view
     * a board can change a field, so their edit would let them mail any address.
     * Every quick edit is on the timeline with the value before it, so the
     * trusted value is read from there.
     *
     * The From of an inbound mail does not count either: it is easy to forge, and
     * the entry's reply address (which matches a reply to the entry) is shown in
     * the thread to everyone who can open the entry, so a mail matched to it
     * proves nothing about who sent it.
     *
     * @return string[] lower case
     */
    public static function reply_addresses( int $id ): array {
        global $wpdb;
        $out = [];
        $row = Submission_Store::get( $id );
        $add = static function ( $addr ) use ( &$out ) {
            $addr = strtolower( trim( (string) $addr ) );
            if ( '' !== $addr && is_email( $addr ) ) {
                $out[ $addr ] = $addr;
            }
        };
        $add( $row['email'] ?? '' );

        $trusted = [];
        $edits   = (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT user_id, data FROM {$wpdb->prefix}entryvault_timeline
              WHERE submission_id = %d AND type = 'field_edited' ORDER BY id ASC",
            $id
        ), ARRAY_A );
        foreach ( $edits as $e ) {
            $d   = json_decode( (string) ( $e['data'] ?? '' ), true );
            $key = is_array( $d ) ? (string) ( $d['field_key'] ?? '' ) : '';
            if ( '' === $key ) {
                continue;
            }
            if ( ! array_key_exists( $key, $trusted ) ) {
                $trusted[ $key ] = (string) ( $d['from'] ?? '' );
            }
            if ( Capabilities::user_can_manage( (int) ( $e['user_id'] ?? 0 ) ) ) {
                $trusted[ $key ] = (string) ( $d['to'] ?? '' );
            }
        }
        foreach ( Submission_Store::fields_for( $id ) as $f ) {
            $key = (string) ( $f['key'] ?? '' );
            $add( array_key_exists( $key, $trusted ) ? $trusted[ $key ] : ( $f['value'] ?? '' ) );
        }
        return array_values( $out );
    }

    /**
     * Permission callback for /submissions/{id}/emails: gate by per-pipeline view cap.
     */
    public function can_view_submission_emails( $req ): bool {
        $id = 0;
        if ( is_object( $req ) && method_exists( $req, 'get_param' ) ) {
            $id = (int) $req->get_param( 'id' );
        } elseif ( is_array( $req ) && isset( $req['id'] ) ) {
            $id = (int) $req['id'];
        }
        if ( $id <= 0 ) {
            return false;
        }
        $sub = Submission_Store::get( $id );
        if ( ! $sub ) {
            return false;
        }
        return Capabilities::current_user_can_view_pipeline( (int) ( $sub['pipeline_id'] ?? 0 ) );
    }

    /**
     * GET /submissions/{id}/emails — return the email thread for a submission.
     */
    public function list_submission_emails( WP_REST_Request $req ): WP_REST_Response {
        $id = (int) $req['id'];
        if ( ! Submission_Store::get( $id ) ) {
            return self::envelope( null, [ 'not_found' ], 404 );
        }
        $emails = array_map( static fn( $e ) => Dates::outward( $e, [ 'created_at' ] ), Submission_Store::emails_for( $id ) );
        return self::envelope( $emails );
    }

    /**
     * GET /submissions/export.csv — stream a CSV of filtered submissions.
     *
     * Reuses Submission_Store::query() filters; bounded at 5000 rows.
     */
    public function export_submissions_csv( WP_REST_Request $req ): WP_REST_Response {
        $params = $req->get_params();
        $args   = [
            'pipeline_id' => isset( $params['pipeline_id'] ) ? (int) $params['pipeline_id'] : 0,
            'stage_id'    => isset( $params['stage_id'] ) ? (int) $params['stage_id'] : 0,
            // sanitize_text_field, NOT sanitize_key — same bug as the admin screen.
            // sanitize_key lowercases and strips spaces, so "Gravity Forms" became
            // "gravityforms" and matched no rows: the export silently returned an
            // empty CSV, which reads as "no submissions" rather than "broken filter".
            'source'      => isset( $params['source'] ) ? sanitize_text_field( (string) $params['source'] ) : '',
            'search'      => isset( $params['search'] ) ? sanitize_text_field( (string) $params['search'] ) : '',
            'date_from'   => isset( $params['date_from'] ) ? self::sanitize_date( (string) $params['date_from'] ) : '',
            'date_to'     => isset( $params['date_to'] ) ? self::sanitize_date( (string) $params['date_to'] ) : '',
            'orderby'     => 'created_at',
            'order'       => 'DESC',
        ];

        // Paged (one query() page is 200 rows), still bounded at 5000.
        $rows = Submission_Store::query_all( $args, 5000 );

        global $wpdb;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming CSV to php://output; WP_Filesystem has no streaming API.
        $fh  = fopen( 'php://temp', 'w+' );
        $cols = [
            'id', 'title', 'email', 'source_plugin', 'pipeline_id',
            'stage_id', 'owner_user_id', 'created_at', 'updated_at', 'fields_json',
        ];
        // Explicit $escape ('' = no escape char) — implicit form is deprecated on
        // PHP 8.4. Header cells are static/safe; no injection guard needed there.
        // BOM first so Excel on Windows reads the file as UTF-8.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- in-memory CSV buffer.
        fwrite( $fh, Submissions_Admin::CSV_BOM );
        fputcsv( $fh, $cols, ',', '"', '' );

        foreach ( $rows as $row ) {
            $sid    = (int) ( $row['id'] ?? 0 );
            $fields = [];
            if ( $sid > 0 ) {
                $field_rows = $wpdb->get_results( $wpdb->prepare(
                    "SELECT field_key, value FROM {$wpdb->prefix}entryvault_submission_data WHERE submission_id = %d",
                    $sid
                ), ARRAY_A );
                if ( is_array( $field_rows ) ) {
                    foreach ( $field_rows as $fr ) {
                        $fields[ (string) ( $fr['field_key'] ?? '' ) ] = (string) ( $fr['value'] ?? '' );
                    }
                }
            }
            fputcsv( $fh, array_map( [ Submissions_Admin::class, 'csv_safe' ], [
                (int) ( $row['id'] ?? 0 ),
                (string) ( $row['title'] ?? '' ),
                (string) ( $row['email'] ?? '' ),
                (string) ( $row['source_plugin'] ?? '' ),
                (int) ( $row['pipeline_id'] ?? 0 ),
                (int) ( $row['stage_id'] ?? 0 ),
                $row['owner_user_id'] === null ? '' : (int) $row['owner_user_id'],
                // Exports keep the site's clock, as before 1.17.0.
                Dates::to_site( $row['created_at'] ?? '' ),
                Dates::to_site( $row['updated_at'] ?? '' ),
                // Keep Korean, Japanese, emoji and URLs readable in the cell
                // instead of \uXXXX and \/ escapes.
                wp_json_encode( $fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            ] ), ',', '"', '' );
        }

        rewind( $fh );
        $body = stream_get_contents( $fh );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- streaming CSV to php://output; WP_Filesystem has no streaming API.
        fclose( $fh );

        $filename = 'entryvault-submissions-' . gmdate( 'Ymd-His' ) . '.csv';
        $response = new WP_REST_Response( $body, 200 );
        if ( method_exists( $response, 'header' ) ) {
            $response->header( 'Content-Type', 'application/octet-stream' );
            $response->header( 'Content-Disposition', 'attachment; filename="' . $filename . '"' );
        }
        // WordPress JSON-encodes every REST body, so the "CSV" arrived as one
        // quoted string full of \n escapes. Send this one as it is.
        add_filter( 'rest_pre_serve_request', [ self::class, 'serve_raw_csv' ], 10, 3 );
        return $response;
    }

    /**
     * rest_pre_serve_request: echo the export route's CSV body unencoded.
     *
     * @param bool              $served
     * @param \WP_HTTP_Response $result
     * @param WP_REST_Request   $request
     */
    public static function serve_raw_csv( $served, $result, $request ) {
        if ( $served || ! $request instanceof WP_REST_Request || '/' . self::NS . '/submissions/export.csv' !== $request->get_route() ) {
            return $served;
        }
        $body = $result instanceof \WP_HTTP_Response ? $result->get_data() : null;
        if ( ! is_string( $body ) ) {
            return $served;
        }
        echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a CSV file download, cells already neutralised by csv_safe().
        return true;
    }

    private static function sanitize_date( string $date ): string {
        $date = trim( $date );
        return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
    }

    public function list_owners(): WP_REST_Response {
        $users = Plugin::owner_users();
        // Someone granted only some boards needs names to assign and filter
        // by, not the team's email addresses.
        $manager = Capabilities::current_user_can_manage();

        $owners = [];
        foreach ( (array) $users as $u ) {
            $owner = [
                'id'           => (int) $u->ID,
                'display_name' => (string) $u->display_name,
            ];
            if ( $manager ) {
                $owner['user_email'] = (string) ( $u->user_email ?? '' );
            }
            $owners[] = $owner;
        }
        return self::envelope( $owners );
    }

    private static function read_params( WP_REST_Request $req ): array {
        $json = $req->get_json_params();
        if ( is_array( $json ) && ! empty( $json ) ) {
            return $json;
        }
        $body = $req->get_body_params();
        if ( is_array( $body ) && ! empty( $body ) ) {
            return $body;
        }
        return $req->get_params();
    }

    private static function envelope( $data, array $errors = [], int $status = 200 ): WP_REST_Response {
        return new WP_REST_Response( [
            'success' => empty( $errors ),
            'data'    => $data,
            'errors'  => $errors,
        ], $status );
    }
}
