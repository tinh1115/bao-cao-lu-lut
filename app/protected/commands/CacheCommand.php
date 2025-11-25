<?php
/**
 * Cache Management Command
 */
class CacheCommand extends CConsoleCommand
{
    public function actionClear()
    {
        echo "Clearing cache...\n";
        
        try {
            Yii::app()->cache->flush();
            echo "Cache cleared successfully at " . date('Y-m-d H:i:s') . "\n";
        } catch (Exception $e) {
            echo "Error clearing cache: " . $e->getMessage() . "\n";
            return 1;
        }
        
        return 0;
    }
    
    public function actionWarm()
    {
        echo "Warming up cache...\n";
        
        // Pre-populate frequently used cache items
        Yii::app()->cache->set('app_version', '1.0.0', 3600);
        
        echo "Cache warmed up at " . date('Y-m-d H:i:s') . "\n";
        return 0;
    }
}
