<?php
/**
 *  BuddyTask Component
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Main  BuddyTask Component Class
 *
 * Inspired by BuddyPress skeleton component
 */
class  BuddyTask_Component extends BP_Component {
	/**
	 * Constructor method
	 *
	 * @package  buddytask
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::start(
			 buddytask_get_slug(),
			 buddytask_get_name(),
			 buddytask_get_includes_dir()
		);

	 	$this->includes();
	 	$this->actions();
	}

	/**
	 * set some actions
	 *
	 * @package  buddytask
	 * @since 1.0.0
	 */
	private function actions() {
		buddypress()->active_components[$this->id] = '1';
	}

	/**
	 *  buddytask needed files
	 *
	 * @package  buddytask
	 * @since 1.0.0
	 *
	 * @uses bp_is_active() to check if group component is active
	 */
	public function includes( $includes = array() ) {
		// Files to include
		$includes = array();

		if ( bp_is_active( 'groups' ) ) {
            $is_buddypress_supported = version_compare( bp_get_version(), '12.0.0-alpha', '>=' );
            if ($is_buddypress_supported) {
                $includes[] = 'buddytask-group-class.php';
            } else {
                $includes[] = 'buddytask-group-legacy-class.php';
            }
		}

		parent::includes( $includes );
	}

	/**
	 * Set up  buddytask globals
	 *
	 * @package  buddytask
	 * @since 1.0.0
	 *
	 * @global obj $bp BuddyPress's global object
	 * @uses buddypress() to get the instance data
	 * @uses  buddytask_get_slug() to get  buddytask root slug
	 */
	public function setup_globals( $args = array() ) {
		$bp = buddypress();

		// Set up the $globals array to be passed along to parent::setup_globals()
		$globals = array(
			'slug'      =>  buddytask_get_slug(),
			'root_slug' => isset( $bp->pages->{$this->id}->slug ) ? $bp->pages->{$this->id}->slug :  buddytask_get_slug(),
            'notification_callback' => array($this, 'format_notifications')
		);

		parent::setup_globals( $globals );
	}

    public function setup_actions() {
        parent::setup_actions();
    }

    public function format_notifications($action, $item_id, $secondary_item_id, $total_items = 1, $format = 'string', $notification_id = 0){
        $in_notification_loop = isset(buddypress()->notifications->query_loop->notification->id);
        if (!$notification_id && $in_notification_loop) {
            $notification_id = bp_get_the_notification_id();
        }
        if (!$notification_id) {
            return null;
        }
        if ($in_notification_loop && (int) bp_get_the_notification_id() === (int) $notification_id) {
            bp_notifications_mark_notification($notification_id, false);
        }

        $parent = bp_notifications_get_meta($notification_id, 'parent_type', true);
        if ($parent === 'post') {
            $post = get_post($secondary_item_id);
            $name = $post->post_title;
            $link = get_permalink($secondary_item_id);
        } else {
            $group = groups_get_group($secondary_item_id);
            $name = $group->name;
            $slug = buddytask_get_slug();
            $link = function_exists('bp_get_group_url')
                ? bp_get_group_url($group, bp_groups_get_path_chunks(array($slug)))
                : bp_get_group_permalink($group) . $slug;
        }
        $title = bp_notifications_get_meta($notification_id, 'task_title', true);

        if (!isset($name) || !isset($link)) {
            return null;
        }

        $text = null;
        switch ( $action ) {
            case 'add_task_member':
                /* translators: %1$s: board name, %2$s: task title */
                $text = sprintf( __( '%1$s: You have been assigned to task %2$s', 'buddytask' ), $name, '<b>' . $title . '</b>' );
                break;
            case 'delete_task_member':
                /* translators: %1$s: board name, %2$s: task title */
                $text = sprintf( __( '%1$s: You have been removed from task %2$s', 'buddytask' ), $name, '<b>' . $title . '</b>' );
                break;
            case 'edit_task':
                /* translators: %1$s: board name, %2$s: task title */
                $text = sprintf( __( '%1$s: Task %2$s has been updated', 'buddytask' ), $name, '<b>' . $title . '</b>' );
                break;
            case 'delete_task':
                /* translators: %1$s: board name, %2$s: task title */
                $text = sprintf( __( '%1$s: Task %2$s has been deleted from the task board', 'buddytask' ), $name, '<b>' . $title . '</b>' );
                break;
        }
        if (!isset($text)) {
            return null;
        }
        if ($format === 'array') {
            return array('text' => wp_strip_all_tags($text), 'link' => esc_url($link));
        }
        return '<a href="' . esc_url($link) . '">' . wp_kses_post($text) . '</a>';
    }
}

/**
 * Loads the component into the $bp global
 *
 * @uses buddypress()
 */
function  buddytask_load_component() {
	buddypress()->buddytask = new  BuddyTask_Component;
}
add_action( 'bp_loaded', 'buddytask_load_component' );
