<?php

class EIR_Deactivator {
    public static function deactivate() {
        // Clear any scheduled events
        wp_clear_scheduled_hook('eir_daily_cleanup');
        
        // Optionally, you can add cleanup code here
        // But we won't delete the database table or options
        // to preserve user data in case of reactivation
    }
} 