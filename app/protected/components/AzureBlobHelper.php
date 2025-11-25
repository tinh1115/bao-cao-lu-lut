<?php

/**
 * Azure Blob Storage Helper
 * Provides methods for uploading, downloading, and managing files in Azure Blob Storage
 */
class AzureBlobHelper
{
    /**
     * Upload file to Azure Blob Storage
     * @param string $localPath Local file path
     * @param string $container Container name
     * @param string $blobName Blob name (filename in container)
     * @return string|false Blob path on success, false on failure
     */
    public static function uploadFile($localPath, $container, $blobName)
    {
        try {
            $connectionString = getenv('AZURE_STORAGE_CONNECTION_STRING');
            if (!$connectionString) {
                // Fallback to account name and key
                $accountName = getenv('AZURE_STORAGE_ACCOUNT');
                $accountKey = getenv('AZURE_STORAGE_KEY');
                
                if (!$accountName || !$accountKey) {
                    throw new Exception('Azure Storage credentials not configured');
                }
                
                $connectionString = "DefaultEndpointsProtocol=https;AccountName={$accountName};AccountKey={$accountKey};EndpointSuffix=core.windows.net";
            }

            $blobClient = MicrosoftAzure\Storage\Blob\BlobRestProxy::createBlobService($connectionString);
            
            // Create container if it doesn't exist
            try {
                $blobClient->createContainer($container);
            } catch (Exception $e) {
                // Container might already exist, ignore
            }

            // Upload blob
            $content = fopen($localPath, 'r');
            $blobClient->createBlockBlob($container, $blobName, $content);
            fclose($content);

            return $container . '/' . $blobName;
        } catch (Exception $e) {
            Yii::log('Azure Blob upload error: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
            return false;
        }
    }

    /**
     * Upload content directly to blob
     * @param string $content Content to upload
     * @param string $container Container name
     * @param string $blobName Blob name
     * @return string|false Blob path on success, false on failure
     */
    public static function uploadContent($content, $container, $blobName)
    {
        try {
            $connectionString = self::getConnectionString();
            $blobClient = MicrosoftAzure\Storage\Blob\BlobRestProxy::createBlobService($connectionString);
            
            // Create container if it doesn't exist
            try {
                $blobClient->createContainer($container);
            } catch (Exception $e) {
                // Container might already exist, ignore
            }

            $blobClient->createBlockBlob($container, $blobName, $content);

            return $container . '/' . $blobName;
        } catch (Exception $e) {
            Yii::log('Azure Blob upload content error: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
            return false;
        }
    }

    /**
     * Get public URL for blob with SAS token
     * @param string $blobPath Path in format "container/blobname"
     * @param integer $expiryHours Hours until SAS token expires
     * @return string|null
     */
    public static function getPublicUrl($blobPath, $expiryHours = 24)
    {
        try {
            list($container, $blobName) = explode('/', $blobPath, 2);
            
            $accountName = getenv('AZURE_STORAGE_ACCOUNT');
            if (!$accountName) {
                throw new Exception('Azure Storage account not configured');
            }

            $connectionString = self::getConnectionString();
            $blobClient = MicrosoftAzure\Storage\Blob\BlobRestProxy::createBlobService($connectionString);
            
            // Generate SAS token
            $sasToken = self::generateSasToken($container, $blobName, $expiryHours);
            
            $blobUrl = "https://{$accountName}.blob.core.windows.net/{$container}/{$blobName}";
            return $blobUrl . '?' . $sasToken;
        } catch (Exception $e) {
            Yii::log('Azure Blob URL generation error: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
            return null;
        }
    }

    /**
     * Delete blob from storage
     * @param string $blobPath Path in format "container/blobname"
     * @return boolean
     */
    public static function deleteFile($blobPath)
    {
        try {
            list($container, $blobName) = explode('/', $blobPath, 2);
            
            $connectionString = self::getConnectionString();
            $blobClient = MicrosoftAzure\Storage\Blob\BlobRestProxy::createBlobService($connectionString);
            
            $blobClient->deleteBlob($container, $blobName);
            return true;
        } catch (Exception $e) {
            Yii::log('Azure Blob delete error: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
            return false;
        }
    }

    /**
     * Get connection string
     * @return string
     * @throws Exception
     */
    private static function getConnectionString()
    {
        $connectionString = getenv('AZURE_STORAGE_CONNECTION_STRING');
        if ($connectionString) {
            return $connectionString;
        }

        $accountName = getenv('AZURE_STORAGE_ACCOUNT');
        $accountKey = getenv('AZURE_STORAGE_KEY');
        
        if (!$accountName || !$accountKey) {
            throw new Exception('Azure Storage credentials not configured');
        }
        
        return "DefaultEndpointsProtocol=https;AccountName={$accountName};AccountKey={$accountKey};EndpointSuffix=core.windows.net";
    }

    /**
     * Generate SAS token for blob access
     * @param string $container
     * @param string $blobName
     * @param integer $expiryHours
     * @return string
     */
    private static function generateSasToken($container, $blobName, $expiryHours)
    {
        $accountName = getenv('AZURE_STORAGE_ACCOUNT');
        $accountKey = getenv('AZURE_STORAGE_KEY');
        
        $signedVersion = '2020-12-06';
        $signedPermissions = 'r'; // read only
        $signedStart = gmdate('Y-m-d\TH:i:s\Z', time() - 300); // Start 5 minutes ago
        $signedExpiry = gmdate('Y-m-d\TH:i:s\Z', time() + ($expiryHours * 3600));
        $signedResource = 'b'; // blob
        $canonicalizedResource = "/blob/{$accountName}/{$container}/{$blobName}";

        $stringToSign = "{$signedPermissions}\n" .
                       "{$signedStart}\n" .
                       "{$signedExpiry}\n" .
                       "{$canonicalizedResource}\n" .
                       "\n" . // signed identifier
                       "\n" . // signed IP
                       "https\n" . // signed protocol
                       "{$signedVersion}\n" .
                       "\n" . // signed resource
                       "\n" . // signed snapshot time
                       "\n" . // signed encryption scope
                       "\n" . // rscc
                       "\n" . // rscd
                       "\n" . // rsce
                       "\n" . // rscl
                       "\n";  // rsct

        $signature = base64_encode(hash_hmac('sha256', $stringToSign, base64_decode($accountKey), true));

        $sasParams = array(
            'sv' => $signedVersion,
            'sp' => $signedPermissions,
            'st' => $signedStart,
            'se' => $signedExpiry,
            'sr' => $signedResource,
            'sig' => $signature,
        );

        return http_build_query($sasParams);
    }
}
