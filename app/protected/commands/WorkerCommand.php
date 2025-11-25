<?php

/**
 * Worker Command for processing export queue
 * Usage: php protected/yiic worker run
 */
class WorkerCommand extends CConsoleCommand
{
    public function actionRun()
    {
        echo "FloodCare Export Worker Started\n";
        echo "Waiting for export jobs...\n";
        
        $redis = Yii::app()->cache;
        
        if (!($redis instanceof CRedisCache)) {
            echo "Error: Redis cache not configured\n";
            return 1;
        }
        
        while (true) {
            try {
                // Block and wait for job (BLPOP with 5 second timeout)
                $result = $redis->executeCommand('BLPOP', array('exports:queue', 5));
                
                if ($result) {
                    list($queue, $payload) = $result;
                    $job = CJSON::decode($payload);
                    
                    echo "[" . date('Y-m-d H:i:s') . "] Processing export #{$job['export_id']}\n";
                    
                    $this->processExport($job);
                }
                
                // Prevent CPU spinning
                usleep(100000); // 0.1 seconds
                
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage() . "\n";
                sleep(5); // Wait before retrying
            }
        }
        
        return 0;
    }
    
    /**
     * Process export job
     * @param array $job
     */
    protected function processExport($job)
    {
        $exportId = $job['export_id'];
        $reportId = $job['report_id'];
        $type = isset($job['type']) ? $job['type'] : 'pdf';
        
        $export = Export::model()->findByPk($exportId);
        if (!$export) {
            echo "Export #{$exportId} not found\n";
            return;
        }
        
        $export->markProcessing();
        
        try {
            $report = Report::model()->findByPk($reportId);
            if (!$report) {
                throw new Exception("Report #{$reportId} not found");
            }
            
            if ($type === 'pdf') {
                $blobPath = $this->generatePdf($report, $export);
            } else {
                $blobPath = $this->generateSummary($report, $export);
            }
            
            $export->markReady($blobPath);
            echo "Export #{$exportId} completed: {$blobPath}\n";
            
        } catch (Exception $e) {
            $export->markError($e->getMessage());
            echo "Export #{$exportId} failed: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Generate PDF export
     * @param Report $report
     * @param Export $export
     * @return string Blob path
     */
    protected function generatePdf($report, $export)
    {
        // Render HTML content
        $html = $this->renderReportHtml($report);
        
        // Save to temp file
        $tempHtml = tempnam(sys_get_temp_dir(), 'report_') . '.html';
        file_put_contents($tempHtml, $html);
        
        $tempPdf = tempnam(sys_get_temp_dir(), 'report_') . '.pdf';
        
        // Use wkhtmltopdf if available, otherwise use simple HTML to PDF
        if ($this->commandExists('wkhtmltopdf')) {
            $cmd = "wkhtmltopdf --quiet {$tempHtml} {$tempPdf}";
            exec($cmd, $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new Exception("PDF generation failed");
            }
        } else {
            // Fallback: just save HTML as "PDF" (or skip PDF generation)
            echo "Warning: wkhtmltopdf not installed, saving HTML instead\n";
            copy($tempHtml, $tempPdf);
        }
        
        // Upload to blob
        $filename = 'report_' . $report->id . '_' . time() . '.pdf';
        $blobPath = AzureBlobHelper::uploadFile($tempPdf, 'exports', $filename);
        
        // Cleanup temp files
        unlink($tempHtml);
        unlink($tempPdf);
        
        if (!$blobPath) {
            throw new Exception("Failed to upload PDF to blob storage");
        }
        
        return $blobPath;
    }
    
    /**
     * Generate text summary export
     * @param Report $report
     * @param Export $export
     * @return string Blob path
     */
    protected function generateSummary($report, $export)
    {
        $content = $report->toPlainText();
        
        $filename = 'report_summary_' . $report->id . '_' . time() . '.txt';
        $blobPath = AzureBlobHelper::uploadContent($content, 'exports', $filename);
        
        if (!$blobPath) {
            throw new Exception("Failed to upload summary to blob storage");
        }
        
        return $blobPath;
    }
    
    /**
     * Render report as HTML for PDF generation
     * @param Report $report
     * @return string HTML content
     */
    protected function renderReportHtml($report)
    {
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Flood Report #' . $report->id . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        h1 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        h2 { color: #34495e; margin-top: 30px; }
        .meta { background: #ecf0f1; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .meta-item { margin: 5px 0; }
        .label { font-weight: bold; color: #7f8c8d; }
        .description { line-height: 1.6; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #3498db; color: white; }
    </style>
</head>
<body>
    <h1>Flood Impact Report #' . $report->id . '</h1>
    
    <div class="meta">
        <div class="meta-item"><span class="label">Status:</span> ' . ucfirst($report->status) . '</div>
        <div class="meta-item"><span class="label">Category:</span> ' . Report::getCategoryOptions()[$report->category] . '</div>
        <div class="meta-item"><span class="label">Submitted:</span> ' . $report->created_at . '</div>
        <div class="meta-item"><span class="label">Reporter:</span> ' . htmlspecialchars($report->user->username) . '</div>
        <div class="meta-item"><span class="label">Address:</span> ' . htmlspecialchars($report->address) . '</div>';
        
        if ($report->location_lat && $report->location_lng) {
            $html .= '<div class="meta-item"><span class="label">Coordinates:</span> ' . $report->location_lat . ', ' . $report->location_lng . '</div>';
        }
        
        $html .= '
    </div>
    
    <h2>Title</h2>
    <p>' . htmlspecialchars($report->title) . '</p>
    
    <h2>Description</h2>
    <div class="description">' . nl2br(htmlspecialchars($report->description)) . '</div>';
    
        $data = $report->getData();
        if (!empty($data)) {
            $html .= '
    <h2>Additional Information</h2>
    <table>
        <tr><th>Field</th><th>Value</th></tr>';
            foreach ($data as $key => $value) {
                $html .= '<tr>
                    <td>' . ucfirst(str_replace('_', ' ', $key)) . '</td>
                    <td>' . htmlspecialchars($value) . '</td>
                </tr>';
            }
            $html .= '
    </table>';
        }
        
        if (count($report->assets) > 0) {
            $html .= '
    <h2>Attachments</h2>
    <ul>';
            foreach ($report->assets as $asset) {
                $html .= '<li>' . htmlspecialchars($asset->filename) . ' (' . $asset->getFormattedSize() . ')</li>';
            }
            $html .= '
    </ul>';
        }
        
        $html .= '
    <div style="margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; color: #7f8c8d; font-size: 12px;">
        <p>Generated: ' . date('Y-m-d H:i:s') . '</p>
        <p>FloodCare System - Flood Impact Documentation & Recovery Support</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Check if command exists in system
     * @param string $command
     * @return boolean
     */
    protected function commandExists($command)
    {
        $return = shell_exec("which $command");
        return !empty($return);
    }
}
