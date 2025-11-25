<?php
/**
 * Queue Worker Command
 * This command will be run by Supervisor to process background jobs
 */
class QueueCommand extends CConsoleCommand
{
    public function actionWorker()
    {
        echo "Queue worker started at " . date('Y-m-d H:i:s') . "\n";
        
        while (true) {
            try {
                // Process jobs from queue (Redis-based)
                $this->processJobs();
                
                // Sleep for a bit to avoid CPU overload
                sleep(5);
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage() . "\n";
                sleep(10);
            }
        }
    }
    
    private function processJobs()
    {
        // Example: Get job from Redis queue
        $redis = Yii::app()->cache;
        
        // Pop job from queue
        $job = $redis->get('queue:jobs');
        
        if ($job) {
            echo "Processing job: " . print_r($job, true) . "\n";
            
            // Process the job here
            // ...
            
            echo "Job completed at " . date('Y-m-d H:i:s') . "\n";
        }
    }
}
