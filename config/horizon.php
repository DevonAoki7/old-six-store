<?php

use Illuminate\Support\Str;

// Horizon 负责安排worker消费任务
return [
    'name' => env('HORIZON_NAME'), // 实例名，区分不同部署
    'domain' => env('HORIZON_DOMAIN'), // Horizon页面绑定的域名，不设置时使用应用所在域名
    'path' => env('HORIZON_PATH', 'horizon'), // 页面访问路径
    'use' => 'default', // 监控数据存在哪里，默认指config/database.php中的redis链接名，用它保存任务状态，指标，worker等信息监控
    'prefix' => env( // horizon的前缀，用于redis的key，默认为laravel_horizon:
        'HORIZON_PREFIX',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_horizon:'
    ),
    // 'middleware' => ['auth:api'], // 访问Horizon页面和相关接口时需要经过的中间件
    'middleware' => [],
    // 队列等待时间告警阈值，用于检测队列等待过久 不是任务执行超时，也不会因此取消任务
    // 使用 high low 时可以分别配置
    // 'waits' => [
    //     'redis:high' => 60,
    //     'redis:low' => 120,
    // ],
    'waits' => [
        'redis:high' => 300,
        'redis:low' => 300,
    ],
    // 任务监控记录保存时长
    'trim' => [
        'recent' => 60, // 最近任务记录保存1h
        'pending' => 60, // 待处理任务监控记录保存1h
        'completed' => 60, // 已完成任务保留1h
        'recent_failed' => 10080, // 最近失败任务记录保存7d
        'failed' => 10080, // 失败任务记录保存7d
        'monitored' => 10080, // 监控记录保存7d
    ],
    // 按 Job 类静默 减少日志
    'silenced' => [
        // App\Jobs\ExampleJob::class,
    ],
    // 按 标签静默
    'silenced_tags' => [
        // 'notifications',
    ],
    // 指标快照保存数量 ！！数量而非小时
    'metrics' => [
        'trim_snapshots' => [
            'job' => 24, // Job指标保留最近24份快照
            'queue' => 24, // 队列指标保留最近24份快照
        ],
    ],
    // 为true 主进程可以先退出，让进程管理器尽早启动新的Horizon，旧worker继续完成正在执行的任务
    'fast_termination' => false,
    'memory_limit' => 64, // Horizon主进程内存 阈值
    'defaults' => [
        // old-six-both 和 old-six-low 是消费组，并不能指定任务用哪个消费组
        // 如果 Job::dispatch() 派发任务时 ->onQueue('low') 那它可能进入这两个中的任意一个
        // 如果 Job::dispatch() 派发任务时 ->onQueue('high') 那它就只会进入old-six-both
        'old-six-both' => [
            'connection' => 'redis',
            'queue' => ['high', 'low'], // 前面的就是高优先级
            'balance' => false, // auto 按负载动态分配 但是auto时优先级不生效
            'minProcesses' => 1, // 每个队列至少保留 1 个 worker
            'maxProcesses' => 2, // 这个消费组最多共 2 个 worker
            'autoScalingStrategy' => 'time', // 根据预计清空各队列所需的时间分配；'size' 则按任务数量分配
            'balanceMaxShift' => 1, // 每轮调整，每个队列进程数最多加多少
            'balanceCooldown' => 3, // 调整间隔，3秒
            'maxTime' => 0, // worker运行最长时间，0表示不按时间重启 3600表示1小时后重启
            'maxJobs' => 0, // worker最多运行多少任务后退出，0表示不限制 1000表示运行1000个任务后退出
            'memory' => 128, // 单个worker内存阈值，单位MB 通常会在任务执行后检查，超出则推出重启，不是单个任务只能128MB硬限制
            'tries' => 1, // 单个任务最多尝试次数
            'timeout' => 300, // 单个任务运行最长时间，超时会被终止
            // -20	最高优先级，设置负值通常需要额外权限
            // 0	默认优先级
            // 10	较低优先级，CPU 忙时更倾向于让出计算资源
            // 19	最低优先级
            'nice' => 0, // 控制cpu优先级，范围：-20~19 数值越小优先级越高，
        ],
        'old-six-low' => [
            'connection' => 'redis',
            'queue' => ['low'], // 前面的就是高优先级
            'balance' => 'auto', // auto 按负载动态分配
            'minProcesses' => 1, // 每个队列至少保留 1 个 worker
            'maxProcesses' => 1, // 这个消费组最多共 6 个 worker
            'autoScalingStrategy' => 'time', // 根据预计清空各队列所需的时间分配；'size' 则按任务数量分配
            'balanceMaxShift' => 1, // 每轮调整，每个队列进程数最多加多少
            'balanceCooldown' => 3, // 调整间隔，3秒
            'maxTime' => 0, // worker运行最长时间，0表示不按时间重启 3600表示1小时后重启
            'maxJobs' => 0, // worker最多运行多少任务后推出，0表示不限制 1000表示运行1000个任务后退出
            'memory' => 128, // 单个worker内存阈值，单位MB 通常会在任务执行后检查，超出则推出重启，不是单个任务只能128MB硬限制
            'tries' => 1, // 单个任务最多尝试次数
            'timeout' => 300, // 单个任务运行最长时间，超时会被终止
            // -20	最高优先级，设置负值通常需要额外权限
            // 0	默认优先级
            // 10	较低优先级，CPU 忙时更倾向于让出计算资源
            // 19	最低优先级
            'nice' => 0, // 控制cpu优先级，范围：-20~19 数值越小优先级越高，
        ],
    ],
    // 根据 .evn 里面的 APP_ENV 配置内容与defaults同名合并
    'environments' => [
        'production' => [
            'old-six-both' => [],
            'old-six-low' => [],
        ],
        'local' => [
            'old-six-both' => [],
            'old-six-low' => [],
        ],
    ],
    'watch' => [
        'app',
        'bootstrap',
        'config/**/*.php',
        'database/**/*.php',
        'public/**/*.php',
        'resources/**/*.php',
        'routes',
        'composer.lock',
        'composer.json',
        '.env',
    ],
];
