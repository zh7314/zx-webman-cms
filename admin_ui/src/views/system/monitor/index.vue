<template>
	<el-container>
		<el-header>
			<div class="left-panel">
				<el-button type="primary" icon="el-icon-refresh" :loading="loading" @click="loadAll">刷新</el-button>
				<el-switch v-model="autoRefresh" active-text="每 30 秒自动刷新" @change="toggleAuto"></el-switch>
				<span class="tip">数据实时取自 MySQL / Redis / 文件系统；慢请求来自前台接口访问日志 request_log</span>
			</div>
			<div class="right-panel">
				<span class="sub-text" v-if="data.checked_at">采集时间 {{ data.checked_at }}</span>
			</div>
		</el-header>

		<div class="stat-row" v-loading="loading">
			<div class="stat-card">
				<div class="stat-label">今日新增新闻</div>
				<div class="stat-value">{{ data.business.news_today ?? 0 }}</div>
				<div class="stat-sub">累计 {{ data.business.news_total ?? 0 }} 篇</div>
			</div>
			<div class="stat-card">
				<div class="stat-label">待处理留言</div>
				<div class="stat-value" :class="(data.business.message_pending || 0) > 0 ? 'warning' : ''">{{ data.business.message_pending ?? 0 }}</div>
				<div class="stat-sub">今日 {{ data.business.message_today ?? 0 }} 条 / 累计 {{ data.business.message_total ?? 0 }} 条</div>
			</div>
			<div class="stat-card">
				<div class="stat-label">24h 慢请求</div>
				<div class="stat-value" :class="(data.slow.count_24h || 0) > 0 ? 'warning' : ''">{{ data.slow.count_24h ?? 0 }}</div>
				<div class="stat-sub">阈值 {{ data.slow.threshold_ms ?? 500 }}ms · 最高 {{ data.slow.max_ms ?? 0 }}ms</div>
			</div>
			<div class="stat-card">
				<div class="stat-label">MySQL QPS</div>
				<div class="stat-value">{{ data.mysql.qps ?? 0 }}</div>
				<div class="stat-sub">连接 {{ data.mysql.threads_connected ?? 0 }} / 运行中 {{ data.mysql.threads_running ?? 0 }}</div>
			</div>
			<div class="stat-card">
				<div class="stat-label">数据库容量</div>
				<div class="stat-value">{{ data.mysql.data_size || '-' }}</div>
				<div class="stat-sub">{{ data.mysql.tables ?? 0 }} 张表 · 缓冲池命中 {{ data.mysql.buffer_hit_rate ?? '-' }}%</div>
			</div>
			<div class="stat-card">
				<div class="stat-label">磁盘使用</div>
				<div class="stat-value" :class="(data.disk.used_percent || 0) > 85 ? 'danger' : ''">{{ data.disk.used_percent ?? 0 }}%</div>
				<div class="stat-sub">剩余 {{ data.disk.free || '-' }}</div>
			</div>
		</div>

		<el-main class="nopadding monitor-main">
			<div class="grid-3">
				<div class="panel">
					<div class="panel-title">应用</div>
					<div class="kv"><span>PHP</span><b>{{ data.app.php_version }}</b></div>
					<div class="kv"><span>Laravel</span><b>{{ data.app.laravel_version }}</b></div>
					<div class="kv"><span>运行环境</span><b>{{ data.app.env }} · {{ data.app.sapi }}</b></div>
					<div class="kv"><span>调试模式</span>
						<el-tag size="small" :type="data.app.debug ? 'danger' : 'info'">{{ data.app.debug ? '开启' : '关闭' }}</el-tag>
					</div>
					<div class="kv"><span>OPcache</span>
						<el-tag size="small" :type="data.app.opcache ? 'success' : 'warning'">{{ data.app.opcache ? '已启用' : '未启用' }}</el-tag>
					</div>
					<div class="kv"><span>路由条数</span><b>{{ data.app.route_total }}</b></div>
					<div class="kv"><span>内存占用</span><b>{{ data.app.memory_usage }}</b></div>
					<div class="kv"><span>运行时长</span><b>{{ data.app.uptime_text }}</b></div>
				</div>

				<div class="panel">
					<div class="panel-title">MySQL</div>
					<div class="kv"><span>版本</span><b>{{ data.mysql.version }}</b></div>
					<div class="kv"><span>库名</span><b>{{ data.mysql.database }}</b></div>
					<div class="kv"><span>运行时长</span><b>{{ data.mysql.uptime_text }}</b></div>
					<div class="kv"><span>连接 / 峰值</span><b>{{ data.mysql.threads_connected }} / {{ data.mysql.max_used_connections }}</b></div>
					<div class="kv"><span>慢查询累计</span><b>{{ data.mysql.slow_queries }}</b></div>
					<div class="kv"><span>慢查询日志</span>
						<el-tag size="small" :type="data.mysql.slow_query_log ? 'success' : 'info'">
							{{ data.mysql.slow_query_log ? '开（' + data.mysql.long_query_time + 's）' : '关' }}
						</el-tag>
					</div>
					<div class="kv"><span>缓冲池</span><b>{{ data.mysql.buffer_pool_size }}</b></div>
					<div class="kv"><span>读命中率</span><b>{{ data.mysql.buffer_hit_rate ?? '-' }}%</b></div>
				</div>

				<div class="panel">
					<div class="panel-title">Redis</div>
					<div class="kv"><span>状态</span>
						<el-tag size="small" :type="data.redis.ok ? 'success' : 'danger'">{{ data.redis.ok ? '正常' : '异常' }}</el-tag>
					</div>
					<div class="kv"><span>版本</span><b>{{ data.redis.version || '-' }}</b></div>
					<div class="kv"><span>内存占用</span><b>{{ data.redis.used_memory || '-' }}</b></div>
					<div class="kv"><span>峰值内存</span><b>{{ data.redis.used_memory_peak || '-' }}</b></div>
					<div class="kv"><span>连接数</span><b>{{ data.redis.connected_clients }}</b></div>
					<div class="kv"><span>键数量</span><b>{{ data.redis.keys }}</b></div>
					<div class="kv"><span>命中率</span><b>{{ data.redis.hit_rate ?? '-' }}%</b></div>
					<div class="kv"><span>运行时长</span><b>{{ data.redis.uptime_text || '-' }}</b></div>
				</div>
			</div>

			<div class="grid-3">
				<div class="panel">
					<div class="panel-title">存储</div>
					<div class="kv"><span>磁盘总容量</span><b>{{ data.disk.total }}</b></div>
					<div class="kv"><span>已用 / 剩余</span><b>{{ data.disk.used }} / {{ data.disk.free }}</b></div>
					<div class="kv"><span>备份目录</span><b>{{ data.disk.backup_files }} 个 · {{ data.disk.backup_size }}</b></div>
					<div class="kv"><span>laravel.log</span><b>{{ data.disk.log_size }}</b></div>
					<div class="kv"><span>缓存驱动</span><b>{{ data.app.cache_store }}</b></div>
					<div class="panel-note">{{ data.disk.backup_dir }}</div>
				</div>

				<div class="panel">
					<div class="panel-title">内容统计</div>
					<div class="kv"><span>新闻</span><b>{{ data.business.news_total }} 篇</b></div>
					<div class="kv"><span>产品</span><b>{{ data.business.product_total }} 个</b></div>
					<div class="kv"><span>下载</span><b>{{ data.business.download_total }} 个</b></div>
					<div class="kv"><span>视频</span><b>{{ data.business.video_total }} 个</b></div>
					<div class="kv"><span>语言</span><b>{{ data.business.lang_total }} 个</b></div>
					<div class="panel-note">内容数量取自各业务表实时统计</div>
				</div>

				<div class="panel">
					<div class="panel-title">待办事项</div>
					<div class="kv"><span>待处理留言</span><b :class="(data.business.message_pending || 0) > 0 ? 'text-danger' : ''">{{ data.business.message_pending }} 条</b></div>
					<div class="kv"><span>今日新增留言</span><b>{{ data.business.message_today }} 条</b></div>
					<div class="kv"><span>反馈总数</span><b>{{ data.business.feedback_total }} 条</b></div>
					<div class="kv"><span>今日新增反馈</span><b>{{ data.business.feedback_today }} 条</b></div>
					<div class="kv"><span>今日新增新闻</span><b>{{ data.business.news_today }} 篇</b></div>
					<div class="panel-note">留言状态为「未处理」时计入待办</div>
				</div>
			</div>

			<div class="grid-2">
				<div class="panel">
					<div class="panel-title">数据表容量 TOP {{ tables.length }}</div>
					<el-table :data="tables" size="small" height="300" border>
						<el-table-column label="表名" prop="table_name" min-width="180" show-overflow-tooltip></el-table-column>
						<el-table-column label="行数" prop="table_rows" width="90" align="right"></el-table-column>
						<el-table-column label="数据" width="90" align="right">
							<template #default="scope">{{ sizeText(scope.row.data_length) }}</template>
						</el-table-column>
						<el-table-column label="索引" width="90" align="right">
							<template #default="scope">{{ sizeText(scope.row.index_length) }}</template>
						</el-table-column>
						<el-table-column label="合计" prop="size_text" width="90" align="right"></el-table-column>
					</el-table>
				</div>

				<div class="panel">
					<div class="panel-title">慢请求 TOP 路径（24h）</div>
					<el-empty v-if="!data.slow.top_paths || !data.slow.top_paths.length" description="24 小时内没有超过阈值的请求" :image-size="70"></el-empty>
					<el-table v-else :data="data.slow.top_paths" size="small" height="300" border>
						<el-table-column label="路径" prop="path" min-width="220" show-overflow-tooltip></el-table-column>
						<el-table-column label="次数" prop="times" width="70" align="right"></el-table-column>
						<el-table-column label="平均" width="90" align="right">
							<template #default="scope">{{ scope.row.avg_ms }} ms</template>
						</el-table-column>
						<el-table-column label="最高" width="90" align="right">
							<template #default="scope">{{ scope.row.max_ms }} ms</template>
						</el-table-column>
					</el-table>
				</div>
			</div>

			<div class="panel">
				<div class="panel-head">
					<div class="panel-title">慢请求明细</div>
					<div class="panel-tools">
						<el-input v-model="search.keyword" placeholder="路径关键字" clearable style="width: 180px"></el-input>
						<el-select v-model="search.method" placeholder="方法" clearable style="width: 110px">
							<el-option label="POST" value="POST"></el-option>
							<el-option label="GET" value="GET"></el-option>
						</el-select>
						<el-select v-model="search.min_ms" placeholder="最低耗时" clearable style="width: 130px">
							<el-option label="≥ 500ms" :value="500"></el-option>
							<el-option label="≥ 1000ms" :value="1000"></el-option>
							<el-option label="≥ 2000ms" :value="2000"></el-option>
						</el-select>
						<el-date-picker v-model="search.range" type="datetimerange" range-separator="至"
										start-placeholder="开始时间" end-placeholder="结束时间"
										value-format="YYYY-MM-DD HH:mm:ss" style="width: 340px"></el-date-picker>
						<el-button type="primary" icon="el-icon-search" @click="searchSlow">查询</el-button>
						<el-button @click="resetSlow">重置</el-button>
						<el-button icon="el-icon-delete" @click="cleanSlow">清理 7 天前</el-button>
					</div>
				</div>
				<scTable ref="slowTable" :apiObj="slowApiObj" :params="slowParams" row-key="id" border stripe>
					<el-table-column label="时间" prop="create_at" width="165"></el-table-column>
					<el-table-column label="方法" prop="method" width="80"></el-table-column>
					<el-table-column label="路径" prop="path" min-width="260" show-overflow-tooltip></el-table-column>
					<el-table-column label="总耗时" width="110" align="right">
						<template #default="scope">
							<el-tag size="small" :type="scope.row.level === '慢' ? 'danger' : (scope.row.level === '偏慢' ? 'warning' : 'info')">
								{{ scope.row.duration_ms }} ms
							</el-tag>
						</template>
					</el-table-column>
					<el-table-column label="IP" prop="ip" width="130"></el-table-column>
					<el-table-column label="返回时间" prop="return_at" width="165"></el-table-column>
				</scTable>
			</div>
		</el-main>
	</el-container>
</template>

<script>
export default {
	name: 'systemMonitor',
	data() {
		return {
			loading: false,
			autoRefresh: false,
			timer: null,
			data: {
				app: {}, mysql: {}, redis: {}, disk: {}, business: {}, slow: {}
			},
			tables: [],
			search: { keyword: '', method: '', min_ms: '', range: [] },
			slowParams: {},
			slowApiObj: this.$API.system.monitor.slowList
		}
	},
	mounted() {
		this.loadAll()
	},
	beforeUnmount() {
		this.stopTimer()
	},
	methods: {
		sizeText(bytes) {
			return this.formatBytes(bytes)
		},
		formatBytes(bytes) {
			const b = Number(bytes || 0)
			if (b <= 0) return '0 B'
			const units = ['B', 'KB', 'MB', 'GB']
			const i = Math.min(Math.floor(Math.log(b) / Math.log(1024)), units.length - 1)
			return (b / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1) + ' ' + units[i]
		},
		async loadAll() {
			this.loading = true
			try {
				const res = await this.$API.system.monitor.overview.post({})
				if (res.code === 200) this.data = res.data
				const t = await this.$API.system.monitor.tableStatus.post({ limit: 12 })
				if (t.code === 200) this.tables = t.data
				if (this.$refs.slowTable) this.$refs.slowTable.reload(this.slowParams)
			} catch {
				// 错误提示由请求拦截器统一处理
			} finally {
				this.loading = false
			}
		},
		searchSlow() {
			const params = {}
			if (this.search.keyword) params.keyword = this.search.keyword
			if (this.search.method) params.method = this.search.method
			if (this.search.min_ms) params.min_ms = this.search.min_ms
			if (this.search.range && this.search.range.length === 2) {
				params.start_time = this.search.range[0]
				params.end_time = this.search.range[1]
			}
			this.slowParams = params
			this.$refs.slowTable.reload(params)
		},
		resetSlow() {
			this.search = { keyword: '', method: '', min_ms: '', range: [] }
			this.slowParams = {}
			this.$refs.slowTable.reload({})
		},
		async cleanSlow() {
			try {
				await this.$confirm('将删除 7 天前的慢请求记录（不影响业务数据），是否继续？', '清理慢日志', {
					type: 'warning', confirmButtonText: '清理', cancelButtonText: '取消'
				})
			} catch {
				return
			}
			const res = await this.$API.system.monitor.cleanSlow.post({ days: 7 })
			if (res.code === 200) {
				this.$message.success(`已清理 ${res.data.deleted} 条慢日志`)
				this.loadAll()
			}
		},
		toggleAuto(val) {
			if (val) {
				this.timer = setInterval(() => this.loadAll(), 30000)
			} else {
				this.stopTimer()
			}
		},
		stopTimer() {
			if (this.timer) {
				clearInterval(this.timer)
				this.timer = null
			}
		}
	}
}
</script>

<style scoped>
.left-panel {
	display: flex;
	align-items: center;
	gap: 10px;
}

.tip {
	font-size: 12px;
	color: var(--el-text-color-secondary);
}

.tip code,
.panel-note code {
	background: var(--el-fill-color-light);
	padding: 1px 4px;
	border-radius: 3px;
}

.sub-text {
	font-size: 12px;
	color: var(--el-text-color-secondary);
}

.text-danger {
	color: var(--el-color-danger);
}

.stat-row {
	display: grid;
	grid-template-columns: repeat(6, 1fr);
	gap: 12px;
	padding: 12px 15px 0;
}

.stat-card {
	background: var(--el-bg-color-overlay);
	border: 1px solid var(--el-border-color-lighter);
	border-radius: var(--app-radius-sm);
	padding: 14px 16px;
}

.stat-label {
	font-size: 12px;
	color: var(--el-text-color-secondary);
	margin-bottom: 6px;
}

.stat-value {
	font-size: 22px;
	font-weight: 600;
	font-variant-numeric: tabular-nums;
}

.stat-value.primary {
	color: var(--el-color-primary);
}

.stat-value.warning {
	color: var(--el-color-warning);
}

.stat-value.danger {
	color: var(--el-color-danger);
}

.stat-sub {
	margin-top: 4px;
	font-size: 12px;
	color: var(--el-text-color-secondary);
}

.monitor-main {
	padding: 12px 15px 15px;
	overflow: visible;
}

.grid-3 {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 12px;
	margin-bottom: 12px;
}

.grid-2 {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 12px;
	margin-bottom: 12px;
}

.panel {
	background: var(--el-bg-color-overlay);
	border: 1px solid var(--el-border-color-lighter);
	border-radius: var(--app-radius-sm);
	padding: 14px 16px;
}

.panel-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	flex-wrap: wrap;
	margin-bottom: 8px;
}

.panel-tools {
	display: flex;
	align-items: center;
	gap: 8px;
	flex-wrap: wrap;
}

.panel-title {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 10px;
}

.panel-note {
	margin-top: 8px;
	font-size: 12px;
	color: var(--el-text-color-secondary);
}

.kv {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 5px 0;
	font-size: 13px;
	border-bottom: 1px dashed var(--el-border-color-lighter);
}

.kv:last-of-type {
	border-bottom: none;
}

.kv span {
	color: var(--el-text-color-secondary);
}

@media (max-width: 1400px) {
	.stat-row {
		grid-template-columns: repeat(3, 1fr);
	}

	.grid-3 {
		grid-template-columns: 1fr 1fr;
	}

	.grid-2 {
		grid-template-columns: 1fr;
	}
}
</style>
