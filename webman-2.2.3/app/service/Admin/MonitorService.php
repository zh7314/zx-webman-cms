<?php

namespace app\service\Admin;

use app\model\Download;
use app\model\Feedback;
use app\model\Lang;
use app\model\Message;
use app\model\News;
use app\model\Product;
use app\model\Video;
use Composer\InstalledVersions;
use support\Db;
use support\Redis;
use Throwable;
use Webman\Route;

class MonitorService
{
    //慢请求阈值（毫秒）
    const SLOW_THRESHOLD_MS = 500;

    public static function overview(): array
    {
        return [
            'checked_at' => date('Y-m-d H:i:s'),
            'app' => self::appInfo(),
            'mysql' => self::mysqlInfo(),
            'redis' => self::redisInfo(),
            'disk' => self::diskInfo(),
            'business' => self::businessInfo(),
            'slow' => self::slowInfo(),
        ];
    }

    protected static function appInfo(): array
    {
        $opcache = false;
        if (function_exists('opcache_get_status')) {
            $status = @opcache_get_status(false);
            $opcache = !empty($status['opcache_enabled']);
        }

        return [
            'php_version' => PHP_VERSION,
            'framework_version' => self::frameworkVersion(),
            'env' => config('app.debug') ? 'local' : 'production',
            'sapi' => PHP_SAPI,
            'debug' => (bool)config('app.debug'),
            'opcache' => $opcache,
            'route_total' => count(Route::getRoutes()),
            'memory_usage' => self::formatBytes(memory_get_usage(true)),
            'cache_store' => 'redis/' . config('redis.client'),
            'uptime_text' => self::systemUptimeText(),
        ];
    }

    protected static function mysqlInfo(): array
    {
        $data = [
            'version' => '-',
            'database' => '-',
            'uptime_text' => '-',
            'threads_connected' => 0,
            'threads_running' => 0,
            'max_used_connections' => 0,
            'slow_queries' => 0,
            'slow_query_log' => false,
            'long_query_time' => 0,
            'buffer_pool_size' => '-',
            'buffer_hit_rate' => null,
            'qps' => 0,
            'data_size' => '-',
            'tables' => 0,
        ];

        try {
            $status = self::keyValue(Db::select('SHOW GLOBAL STATUS'));
            $variables = self::keyValue(Db::select('SHOW VARIABLES'));

            $version = Db::selectOne('SELECT VERSION() AS v');
            $uptime = (int)($status['Uptime'] ?? 0);
            $questions = (int)($status['Questions'] ?? 0);
            $reads = (int)($status['Innodb_buffer_pool_reads'] ?? 0);
            $readRequests = (int)($status['Innodb_buffer_pool_read_requests'] ?? 0);

            $database = Db::getDatabaseName();
            $size = Db::selectOne(
                'SELECT SUM(data_length + index_length) AS size, COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = ?',
                [$database]
            );

            $data['version'] = $version->v ?? '-';
            $data['database'] = $database;
            $data['uptime_text'] = $uptime > 0 ? self::formatDuration($uptime) : '-';
            $data['threads_connected'] = (int)($status['Threads_connected'] ?? 0);
            $data['threads_running'] = (int)($status['Threads_running'] ?? 0);
            $data['max_used_connections'] = (int)($status['Max_used_connections'] ?? 0);
            $data['slow_queries'] = (int)($status['Slow_queries'] ?? 0);
            $data['slow_query_log'] = strtoupper((string)($variables['slow_query_log'] ?? 'OFF')) === 'ON';
            $data['long_query_time'] = (float)($variables['long_query_time'] ?? 0);
            $data['buffer_pool_size'] = self::formatBytes((int)($variables['innodb_buffer_pool_size'] ?? 0));
            $data['buffer_hit_rate'] = $readRequests > 0 ? round((1 - $reads / $readRequests) * 100, 2) : null;
            $data['qps'] = $uptime > 0 ? round($questions / $uptime, 2) : 0;
            $data['data_size'] = self::formatBytes((int)($size->size ?? 0));
            $data['tables'] = (int)($size->cnt ?? 0);
        } catch (Throwable $e) {
            //连接异常时返回默认值，页面继续渲染
        }

        return $data;
    }

    protected static function redisInfo(): array
    {
        $data = [
            'ok' => false,
            'version' => null,
            'used_memory' => null,
            'used_memory_peak' => null,
            'connected_clients' => 0,
            'keys' => 0,
            'hit_rate' => null,
            'uptime_text' => '-',
        ];

        try {
            $info = self::flattenRedisInfo((array)Redis::info());

            $hits = (int)($info['keyspace_hits'] ?? 0);
            $misses = (int)($info['keyspace_misses'] ?? 0);
            $uptime = (int)($info['uptime_in_seconds'] ?? 0);

            $data['ok'] = true;
            $data['version'] = $info['redis_version'] ?? null;
            $data['used_memory'] = $info['used_memory_human'] ?? null;
            $data['used_memory_peak'] = $info['used_memory_peak_human'] ?? null;
            $data['connected_clients'] = (int)($info['connected_clients'] ?? 0);
            $data['hit_rate'] = ($hits + $misses) > 0 ? round($hits / ($hits + $misses) * 100, 2) : null;
            $data['uptime_text'] = $uptime > 0 ? self::formatDuration($uptime) : '-';

            try {
                $data['keys'] = (int)Redis::dbsize();
            } catch (Throwable $e) {
                $data['keys'] = self::redisKeysFromInfo($info);
            }
        } catch (Throwable $e) {
            //Redis 未启用或不可用
        }

        return $data;
    }

    protected static function diskInfo(): array
    {
        $base = base_path();
        $total = @disk_total_space($base);
        $free = @disk_free_space($base);
        $total = $total === false ? 0 : (float)$total;
        $free = $free === false ? 0 : (float)$free;
        $used = max($total - $free, 0);

        $backupDir = runtime_path() . DIRECTORY_SEPARATOR . 'backup';
        $backup = self::dirStat($backupDir);

        $logDir = runtime_path() . DIRECTORY_SEPARATOR . 'logs';
        $log = self::dirStat($logDir, '/\.log$/');

        return [
            'total' => self::formatBytes($total),
            'used' => self::formatBytes($used),
            'free' => self::formatBytes($free),
            'used_percent' => $total > 0 ? round($used / $total * 100, 1) : 0,
            'backup_files' => $backup['files'],
            'backup_size' => self::formatBytes($backup['size']),
            'backup_dir' => $backupDir,
            'log_size' => self::formatBytes($log['size']),
        ];
    }

    protected static function businessInfo(): array
    {
        $today = date('Y-m-d 00:00:00');

        return [
            'news_today' => self::safeCount(fn() => News::where('create_at', '>=', $today)->count()),
            'news_total' => self::safeCount(fn() => News::count()),
            'product_total' => self::safeCount(fn() => Product::count()),
            'download_total' => self::safeCount(fn() => Download::count()),
            'video_total' => self::safeCount(fn() => Video::count()),
            'lang_total' => self::safeCount(fn() => Lang::count()),
            'message_today' => self::safeCount(fn() => Message::where('create_at', '>=', $today)->count()),
            'message_pending' => self::safeCount(fn() => Message::where('status', 10)->count()),
            'message_total' => self::safeCount(fn() => Message::count()),
            'feedback_today' => self::safeCount(fn() => Feedback::where('create_at', '>=', $today)->count()),
            'feedback_total' => self::safeCount(fn() => Feedback::count()),
            'content_trend' => self::contentTrend(14),
        ];
    }

    protected static function contentTrend(int $days = 14): array
    {
        $days = $days > 0 ? $days : 14;
        $start = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));

        $news = self::countByDay('news', $start);
        $messages = self::countByDay('message', $start);

        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $trend[] = [
                'day' => $day,
                'news' => (int)($news[$day] ?? 0),
                'message' => (int)($messages[$day] ?? 0),
            ];
        }

        return $trend;
    }

    protected static function countByDay(string $table, string $since): array
    {
        try {
            return Db::table($table)
                ->where('create_at', '>=', $since)
                ->selectRaw('DATE(create_at) AS day, COUNT(*) AS total')
                ->groupBy('day')
                ->pluck('total', 'day')
                ->toArray();
        } catch (Throwable $e) {
            return [];
        }
    }

    protected static function slowInfo(): array
    {
        $threshold = self::SLOW_THRESHOLD_MS;
        $since = date('Y-m-d H:i:s', time() - 86400);
        $durationExpr = 'TIMESTAMPDIFF(MICROSECOND, create_at, return_at)';

        $count = 0;
        $maxMs = 0;
        $topPaths = [];

        try {
            $base = fn() => Db::table('request_log')
                ->whereNotNull('return_at')
                ->where('create_at', '>=', $since);

            $count = $base()
                ->whereRaw("$durationExpr >= ?", [$threshold * 1000])
                ->count();

            $max = $base()->max(Db::raw("$durationExpr / 1000"));
            $maxMs = $max ? (int)round((float)$max) : 0;

            $topPaths = $base()
                ->whereRaw("$durationExpr >= ?", [$threshold * 1000])
                ->selectRaw("SUBSTRING_INDEX(url, CHAR(63), 1) AS path, COUNT(*) AS times")
                ->selectRaw("ROUND(AVG($durationExpr) / 1000) AS avg_ms")
                ->selectRaw("ROUND(MAX($durationExpr) / 1000) AS max_ms")
                ->groupBy('path')
                ->orderByDesc('times')
                ->limit(8)
                ->get()
                ->map(fn($row) => [
                    'path' => $row->path,
                    'times' => (int)$row->times,
                    'avg_ms' => (int)$row->avg_ms,
                    'max_ms' => (int)$row->max_ms,
                ])
                ->toArray();
        } catch (Throwable $e) {
            //日志表不存在或异常时返回空数据
        }

        return [
            'threshold_ms' => $threshold,
            'count_24h' => $count,
            'max_ms' => $maxMs,
            'top_paths' => $topPaths,
        ];
    }

    public static function tableStatus(int $limit = 12): array
    {
        $limit = $limit > 0 ? $limit : 12;

        try {
            $rows = Db::select(
                'SELECT TABLE_NAME AS table_name, TABLE_ROWS AS table_rows, DATA_LENGTH AS data_length, INDEX_LENGTH AS index_length
                 FROM information_schema.tables
                 WHERE table_schema = ?
                 ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC
                 LIMIT ' . $limit,
                [Db::getDatabaseName()]
            );
        } catch (Throwable $e) {
            return [];
        }

        return array_map(function ($row) {
            $size = (int)$row->data_length + (int)$row->index_length;
            return [
                'table_name' => $row->table_name,
                'table_rows' => (int)$row->table_rows,
                'data_length' => (int)$row->data_length,
                'index_length' => (int)$row->index_length,
                'size_text' => self::formatBytes($size),
            ];
        }, $rows);
    }

    public static function slowList(array $where = [], int $page = 0, int $pageSize = 0): array
    {
        $threshold = self::SLOW_THRESHOLD_MS;
        $durationExpr = 'TIMESTAMPDIFF(MICROSECOND, create_at, return_at)';

        $query = Db::table('request_log')->whereNotNull('return_at');

        if (!empty($where['keyword'])) {
            $query = $query->where('url', 'like', '%' . $where['keyword'] . '%');
        }
        if (!empty($where['method'])) {
            $query = $query->where('method', strtoupper($where['method']));
        }
        if (!empty($where['start_time'])) {
            $query = $query->where('create_at', '>=', $where['start_time']);
        }
        if (!empty($where['end_time'])) {
            $query = $query->where('create_at', '<=', $where['end_time']);
        }
        if (!empty($where['min_ms'])) {
            $query = $query->whereRaw("$durationExpr >= ?", [(int)$where['min_ms'] * 1000]);
        }

        $count = $query->count();

        if ($page > 0 && $pageSize > 0) {
            $query = $query->forPage($page, $pageSize);
        }

        $list = $query
            ->select('id', 'create_at', 'return_at', 'method', 'url', 'ip')
            ->selectRaw("ROUND($durationExpr / 1000) AS duration_ms")
            ->selectRaw("SUBSTRING_INDEX(url, CHAR(63), 1) AS path")
            ->orderByDesc('id')
            ->get()
            ->map(function ($row) use ($threshold) {
                $duration = (int)$row->duration_ms;
                $row = (array)$row;
                $row['level'] = $duration >= $threshold * 2 ? '慢' : ($duration >= $threshold ? '偏慢' : '正常');
                return $row;
            })
            ->toArray();

        return ['count' => $count, 'list' => $list];
    }

    public static function cleanSlow(int $days = 7, int $threshold = self::SLOW_THRESHOLD_MS): int
    {
        $days = $days > 0 ? $days : 7;

        return Db::table('request_log')
            ->where('create_at', '<', date('Y-m-d H:i:s', time() - $days * 86400))
            ->whereRaw('TIMESTAMPDIFF(MICROSECOND, create_at, return_at) >= ?', [$threshold * 1000])
            ->delete();
    }

    protected static function safeCount(callable $callback): int
    {
        try {
            return (int)$callback();
        } catch (Throwable $e) {
            return 0;
        }
    }

    protected static function dirStat(string $dir, string $pattern = ''): array
    {
        $files = 0;
        $size = 0;
        if (is_dir($dir)) {
            foreach (glob($dir . '/*') ?: [] as $file) {
                if (!is_file($file)) {
                    continue;
                }
                if ($pattern !== '' && !preg_match($pattern, $file)) {
                    continue;
                }
                $files++;
                $size += (int)filesize($file);
            }
        }

        return ['files' => $files, 'size' => $size];
    }

    protected static function frameworkVersion(): string
    {
        if (!class_exists(InstalledVersions::class)) {
            return '-';
        }

        try {
            return (string)InstalledVersions::getPrettyVersion('workerman/webman-framework');
        } catch (Throwable $e) {
            return '-';
        }
    }

    protected static function keyValue(array $rows): array
    {
        $data = [];
        foreach ($rows as $row) {
            $row = (array)$row;
            if (isset($row['Variable_name'])) {
                $data[$row['Variable_name']] = $row['Value'] ?? null;
            }
        }
        return $data;
    }

    protected static function flattenRedisInfo(array $info): array
    {
        $flat = [];
        foreach ($info as $key => $value) {
            if (is_array($value)) {
                $flat = array_merge($flat, $value);
            } else {
                $flat[$key] = $value;
            }
        }
        return $flat;
    }

    protected static function redisKeysFromInfo(array $info): int
    {
        $keys = 0;
        foreach ($info as $key => $value) {
            if (!is_string($key) || !str_starts_with($key, 'db')) {
                continue;
            }
            //phpredis 返回 "keys=12,expires=0" 字符串，predis 返回 ['keys' => 12] 数组
            if (is_string($value) && preg_match('/keys=(\d+)/', $value, $m)) {
                $keys += (int)$m[1];
            } elseif (is_array($value)) {
                $keys += (int)($value['keys'] ?? 0);
            }
        }
        return $keys;
    }

    protected static function systemUptimeText(): string
    {
        if (is_readable('/proc/uptime')) {
            $content = @file_get_contents('/proc/uptime');
            if ($content !== false) {
                $seconds = (int)explode(' ', trim($content))[0];
                if ($seconds > 0) {
                    return self::formatDuration($seconds);
                }
            }
        }
        return '-';
    }

    protected static function formatDuration(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return $days . ' 天 ' . $hours . ' 小时';
        }
        if ($hours > 0) {
            return $hours . ' 小时 ' . $minutes . ' 分钟';
        }
        return $minutes . ' 分钟';
    }

    protected static function formatBytes(float|int $bytes): string
    {
        $bytes = (float)$bytes;
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int)floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);
        return round($value, $power === 0 ? 0 : 1) . ' ' . $units[$power];
    }
}
