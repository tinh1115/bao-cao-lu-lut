<?php
/**
 * Session Cleanup Command
 */
class SessionCommand extends CConsoleCommand
{
    public function actionCleanup()
    {
        echo "Cleaning up expired sessions at " . date('Y-m-d H:i:s') . "\n";
        
        try {
            // Redis-based session cleanup
            // Sessions are automatically cleaned up by Redis TTL
            // But we can add additional cleanup logic here
            
            echo "Session cleanup completed\n";
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return 1;
        }
        
        return 0;
    }
}
