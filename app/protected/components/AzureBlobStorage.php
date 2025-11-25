<?php
/**
 * Azure Blob Storage Component for Yii 1.x
 * 
 * This component provides basic Azure Blob Storage operations
 */
class AzureBlobStorage extends CApplicationComponent
{
    public $accountName;
    public $accountKey;
    public $containerName;
    
    private $_baseUrl;
    
    public function init()
    {
        parent::init();
        $this->_baseUrl = "https://{$this->accountName}.blob.core.windows.net/{$this->containerName}";
    }
    
    /**
     * Upload a file to Azure Blob Storage
     * @param string $localPath Local file path
     * @param string $blobName Blob name in storage
     * @return bool
     */
    public function upload($localPath, $blobName)
    {
        if (!file_exists($localPath)) {
            return false;
        }
        
        $fileContent = file_get_contents($localPath);
        return $this->uploadContent($fileContent, $blobName);
    }
    
    /**
     * Upload content to Azure Blob Storage
     * @param string $content File content
     * @param string $blobName Blob name in storage
     * @return bool
     */
    public function uploadContent($content, $blobName)
    {
        $date = gmdate('D, d M Y H:i:s T');
        $contentLength = strlen($content);
        $blobType = 'BlockBlob';
        
        $url = "{$this->_baseUrl}/{$blobName}";
        
        $headers = array(
            "x-ms-date: {$date}",
            "x-ms-version: 2020-04-08",
            "x-ms-blob-type: {$blobType}",
            "Content-Type: application/octet-stream",
            "Content-Length: {$contentLength}",
        );
        
        // Generate authorization signature
        $signature = $this->generateSignature('PUT', $blobName, $date, $contentLength);
        $headers[] = "Authorization: {$signature}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $content);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode >= 200 && $httpCode < 300;
    }
    
    /**
     * Get blob URL
     * @param string $blobName
     * @return string
     */
    public function getUrl($blobName)
    {
        return "{$this->_baseUrl}/{$blobName}";
    }
    
    /**
     * Delete a blob
     * @param string $blobName
     * @return bool
     */
    public function delete($blobName)
    {
        $date = gmdate('D, d M Y H:i:s T');
        $url = "{$this->_baseUrl}/{$blobName}";
        
        $headers = array(
            "x-ms-date: {$date}",
            "x-ms-version: 2020-04-08",
        );
        
        $signature = $this->generateSignature('DELETE', $blobName, $date);
        $headers[] = "Authorization: {$signature}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode >= 200 && $httpCode < 300;
    }
    
    /**
     * Generate Azure Storage authorization signature
     * @param string $method HTTP method
     * @param string $blobName Blob name
     * @param string $date Request date
     * @param int $contentLength Content length
     * @return string
     */
    private function generateSignature($method, $blobName, $date, $contentLength = 0)
    {
        $stringToSign = "{$method}\n";
        $stringToSign .= "\n"; // Content-Encoding
        $stringToSign .= "\n"; // Content-Language
        $stringToSign .= ($contentLength > 0 ? $contentLength : '') . "\n"; // Content-Length
        $stringToSign .= "\n"; // Content-MD5
        $stringToSign .= ($method === 'PUT' ? "application/octet-stream" : '') . "\n"; // Content-Type
        $stringToSign .= "\n"; // Date
        $stringToSign .= "\n"; // If-Modified-Since
        $stringToSign .= "\n"; // If-Match
        $stringToSign .= "\n"; // If-None-Match
        $stringToSign .= "\n"; // If-Unmodified-Since
        $stringToSign .= "\n"; // Range
        $stringToSign .= "x-ms-blob-type:BlockBlob\n";
        $stringToSign .= "x-ms-date:{$date}\n";
        $stringToSign .= "x-ms-version:2020-04-08\n";
        $stringToSign .= "/{$this->accountName}/{$this->containerName}/{$blobName}";
        
        $signature = base64_encode(hash_hmac('sha256', $stringToSign, base64_decode($this->accountKey), true));
        
        return "SharedKey {$this->accountName}:{$signature}";
    }
}
