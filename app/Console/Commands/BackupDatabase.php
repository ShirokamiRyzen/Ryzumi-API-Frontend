<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup-nextcloud';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup database to Nextcloud via WebDAV';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting database backup to Nextcloud...');

        $nextcloudUrl = config('services.nextcloud.url');
        $nextcloudUser = config('services.nextcloud.user');
        $nextcloudPassword = config('services.nextcloud.password');
        $nextcloudPath = config('services.nextcloud.path', 'Automated_MariaDB_Backup/Ryzumi-API-Frontend/');

        if (! $nextcloudUrl || ! $nextcloudUser || ! $nextcloudPassword) {
            $this->error('Nextcloud credentials are not configured in environment variables.');

            return SymfonyCommand::FAILURE;
        }

        $connectionName = config('database.default');
        $dbConfig = config('database.connections')[$connectionName] ?? null;

        if (! $dbConfig) {
            $this->error("Database connection '{$connectionName}' config not found.");

            return SymfonyCommand::FAILURE;
        }

        $driver = $dbConfig['driver'] ?? '';
        $database = $dbConfig['database'] ?? '';

        $tempDumpFile = tempnam(sys_get_temp_dir(), 'db_backup_');

        $this->info("Exporting database ({$driver})...");

        try {
            if ($driver === 'sqlite') {
                if (! file_exists($database)) {
                    $this->error("SQLite database file not found at: {$database}");

                    return SymfonyCommand::FAILURE;
                }
                copy($database, $tempDumpFile);
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                $host = $dbConfig['host'] ?? '127.0.0.1';
                $port = $dbConfig['port'] ?? '3306';
                $username = $dbConfig['username'] ?? '';
                $password = $dbConfig['password'] ?? '';

                $mysqldump = $this->getMysqldumpBinary();
                $mysqldumpFound = false;

                try {
                    if ($mysqldump !== 'mysqldump' && file_exists($mysqldump) && is_executable($mysqldump)) {
                        $mysqldumpFound = true;
                    } else {
                        $check = Process::run([$mysqldump, '--version']);
                        if ($check->successful()) {
                            $mysqldumpFound = true;
                        }
                    }
                } catch (\Exception $e) {
                    $mysqldumpFound = false;
                }

                if ($mysqldumpFound) {
                    $process = Process::env([
                        'MYSQL_PWD' => $password,
                    ])->run([
                        $mysqldump,
                        "-u{$username}",
                        "-h{$host}",
                        "-P{$port}",
                        "--result-file={$tempDumpFile}",
                        $database,
                    ]);

                    if (! $process->successful()) {
                        $this->warn('mysqldump failed: '.$process->errorOutput().'. Falling back to native PHP exporter.');
                        $this->mysqlDumpNative($dbConfig, $tempDumpFile);
                    }
                } else {
                    $this->info('mysqldump binary not found. Falling back to native PHP exporter.');
                    $this->mysqlDumpNative($dbConfig, $tempDumpFile);
                }
            } else {
                $this->error("Unsupported database driver: {$driver}");

                return SymfonyCommand::FAILURE;
            }

            if (! file_exists($tempDumpFile) || filesize($tempDumpFile) === 0) {
                $this->error('Database export file is empty or was not created.');

                return SymfonyCommand::FAILURE;
            }

            $this->info('Uploading to Nextcloud via WebDAV...');
            $baseUrl = rtrim($nextcloudUrl, '/').'/remote.php/dav/files/'.$nextcloudUser.'/';
            $folderPath = trim($nextcloudPath, '/');
            if ($folderPath !== '') {
                $folderPath .= '/';
            }

            // Create directories if needed
            $parts = array_filter(explode('/', trim($nextcloudPath, '/')));
            $current = '';
            foreach ($parts as $part) {
                $current .= ($current === '' ? '' : '/').$part;
                $dirUrl = $baseUrl.$current;
                $response = Http::withBasicAuth($nextcloudUser, $nextcloudPassword)
                    ->send('MKCOL', $dirUrl);

                if (! $response->successful() && $response->status() !== 405) {
                    $this->warn("Directory creation warning for '{$current}': ".$response->body());
                }
            }

            $filename = 'db-backup-'.$database.'-'.date('Y-m-d-H-i-s').'.sql';
            $uploadUrl = $baseUrl.$folderPath.$filename;
            $fileStream = fopen($tempDumpFile, 'r');

            $response = Http::withBasicAuth($nextcloudUser, $nextcloudPassword)
                ->withBody($fileStream, 'application/sql')
                ->put($uploadUrl);

            if ($fileStream) {
                fclose($fileStream);
            }
            unlink($tempDumpFile);

            if (! $response->successful()) {
                $this->error('Failed to upload file to Nextcloud: '.$response->body());

                return SymfonyCommand::FAILURE;
            }

            $this->info('Successfully uploaded backup: '.$filename);

            // Clean up old backups (keep 30)
            $this->info('Cleaning up old backups (keeping 30)...');
            $response = Http::withBasicAuth($nextcloudUser, $nextcloudPassword)
                ->withHeaders([
                    'Depth' => '1',
                ])
                ->send('PROPFIND', $baseUrl.$folderPath);

            if ($response->status() === 207) {
                $xml = simplexml_load_string($response->body());
                if ($xml) {
                    $xml->registerXPathNamespace('d', 'DAV:');
                    $files = [];
                    foreach ($xml->xpath('//d:response') as $item) {
                        $href = urldecode((string) $item->xpath('d:href')[0]);

                        $isCollection = false;
                        $resourcetype = $item->xpath('d:propstat/d:prop/d:resourcetype');
                        if (! empty($resourcetype)) {
                            $children = $resourcetype[0]->children('DAV:');
                            if (isset($children->collection)) {
                                $isCollection = true;
                            }
                        }
                        if ($isCollection) {
                            continue;
                        }

                        $itemFilename = basename($href);
                        if (preg_match('/^db-backup-.*\.sql$/', $itemFilename)) {
                            $lastModifiedNode = $item->xpath('d:propstat/d:prop/d:getlastmodified');
                            $time = ! empty($lastModifiedNode) ? strtotime((string) $lastModifiedNode[0]) : 0;

                            $deleteUrl = rtrim($nextcloudUrl, '/').'/'.ltrim($href, '/');

                            $files[] = [
                                'url' => $deleteUrl,
                                'time' => $time,
                                'name' => $itemFilename,
                            ];
                        }
                    }

                    usort($files, function ($a, $b) {
                        return $a['time'] <=> $b['time'];
                    });

                    $limit = 30;
                    if (count($files) > $limit) {
                        $toDeleteCount = count($files) - $limit;
                        for ($i = 0; $i < $toDeleteCount; $i++) {
                            $deleteUrl = $files[$i]['url'];
                            $this->info('Deleting old backup: '.$files[$i]['name']);
                            Http::withBasicAuth($nextcloudUser, $nextcloudPassword)
                                ->delete($deleteUrl);
                        }
                    }
                }
            } else {
                $this->warn('Could not list folder contents for cleanup. Status: '.$response->status());
            }

            $this->info('Backup process finished successfully!');

            return SymfonyCommand::SUCCESS;
        } catch (\Exception $e) {
            $this->error('An error occurred during backup: '.$e->getMessage());
            if (isset($tempDumpFile) && file_exists($tempDumpFile)) {
                unlink($tempDumpFile);
            }

            return SymfonyCommand::FAILURE;
        }
    }

    /**
     * Resolve the path to the mysqldump binary.
     */
    protected function getMysqldumpBinary(): string
    {
        $commonPaths = [
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/opt/local/bin/mysqldump',
            '/usr/mysql/bin/mysqldump',
            '/usr/local/mysql/bin/mysqldump',
            '/usr/bin/mysql/mysqldump',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        return 'mysqldump';
    }

    /**
     * Fallback native PHP MySQL dumper using PDO.
     */
    protected function mysqlDumpNative(array $dbConfig, string $outputFile): void
    {
        $host = $dbConfig['host'] ?? '127.0.0.1';
        $port = $dbConfig['port'] ?? '3306';
        $database = $dbConfig['database'] ?? '';
        $username = $dbConfig['username'] ?? '';
        $password = $dbConfig['password'] ?? '';
        $charset = $dbConfig['charset'] ?? 'utf8mb4';

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
        $options = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ];

        $pdo = new \PDO($dsn, $username, $password, $options);

        $handle = fopen($outputFile, 'w');
        if (! $handle) {
            throw new \Exception("Cannot open file for writing: {$outputFile}");
        }

        // Disable foreign keys check
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE=\"NO_AUTO_VALUE_ON_ZERO\";\n");
        fwrite($handle, "SET time_zone = \"+00:00\";\n\n");

        // Get all tables
        $tables = [];
        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        while ($row = $stmt->fetch(\PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        foreach ($tables as $table) {
            fwrite($handle, "-- ------------------------------------------------------\n");
            fwrite($handle, "-- Table structure for table `{$table}`\n");
            fwrite($handle, "-- ------------------------------------------------------\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

            // Show create table
            $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
            $createRow = $createStmt->fetch();
            $createSql = $createRow['Create Table'] ?? $createRow['Create table'] ?? '';
            fwrite($handle, $createSql.";\n\n");

            fwrite($handle, "-- ------------------------------------------------------\n");
            fwrite($handle, "-- Dumping data for table `{$table}`\n");
            fwrite($handle, "-- ------------------------------------------------------\n");

            // Select data
            $selectStmt = $pdo->query("SELECT * FROM `{$table}`");
            while ($row = $selectStmt->fetch()) {
                $keys = array_keys($row);
                $escapedKeys = array_map(function ($key) {
                    return '`'.str_replace('`', '``', $key).'`';
                }, $keys);

                $values = array_values($row);
                $escapedValues = array_map(function ($value) use ($pdo) {
                    if ($value === null) {
                        return 'NULL';
                    }

                    return $pdo->quote($value);
                }, $values);

                $insertSql = 'INSERT INTO `'.$table.'` ('.implode(', ', $escapedKeys).') VALUES ('.implode(', ', $escapedValues).");\n";
                fwrite($handle, $insertSql);
            }
            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }
}
