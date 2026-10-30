<template>
	<el-container>
		<el-main class="nopadding">
			<el-container>
				<el-header>
					<div class="left-panel">
						<el-button icon="el-icon-refresh" @click="refresh">刷新</el-button>
						<span class="log-tip">单击任意行查看请求参数、请求头与返回数据</span>
					</div>
					<div class="right-panel">
						<div class="right-panel-search">
							<el-select v-model="search.method" placeholder="请求方式" clearable style="width: 120px">
								<el-option v-for="m in methodOptions" :key="m" :label="m" :value="m"></el-option>
							</el-select>
							<el-date-picker v-model="search.range" type="datetimerange" range-separator="至"
											start-placeholder="开始时间" end-placeholder="结束时间"
											value-format="YYYY-MM-DD HH:mm:ss" :shortcuts="shortcuts"
											style="width: 350px"></el-date-picker>
							<el-button type="primary" icon="el-icon-search" @click="upsearch">搜索</el-button>
							<el-button @click="reset">重置</el-button>
						</div>
					</div>
				</el-header>
				<el-main class="nopadding">
					<scTable ref="table" :apiObj="apiObj" row-key="id" stripe highlightCurrentRow @row-click="rowClick">
						<el-table-column label="ID" prop="id" width="64"></el-table-column>
						<el-table-column label="请求方式" width="88">
							<template #default="scope">
								<span class="method-chip" :class="chipClass(scope.row.method)">{{ scope.row.method || '-' }}</span>
							</template>
						</el-table-column>
						<el-table-column label="接口" min-width="260">
							<template #default="scope">
								<div class="log-path">{{ scope.row.url || '-' }}</div>
							</template>
						</el-table-column>
						<el-table-column label="请求参数" min-width="180">
							<template #default="scope">
								<span class="log-json">{{ jsonPreview(scope.row.params) }}</span>
							</template>
						</el-table-column>
						<el-table-column label="请求 IP" prop="ip" width="120"></el-table-column>
						<el-table-column label="耗时" width="84">
							<template #default="scope">
								<span class="log-cost" :class="costClass(scope.row)">{{ costText(scope.row) }}</span>
							</template>
						</el-table-column>
						<el-table-column label="请求时间" width="160">
							<template #default="scope">
								<div>{{ scope.row.create_at || '-' }}</div>
								<div class="log-sub">{{ returnSub(scope.row) }}</div>
							</template>
						</el-table-column>
						<el-table-column label="操作" width="64" fixed="right" align="center">
							<template #default="scope">
								<el-button text type="primary" @click.stop="rowClick(scope.row)">详情</el-button>
							</template>
						</el-table-column>
					</scTable>
				</el-main>
			</el-container>
		</el-main>
	</el-container>

	<el-drawer v-model="infoDrawer" :title="drawerTitle" size="min(840px, 96%)" destroy-on-close>
		<info ref="info"></info>
	</el-drawer>
</template>

<script>
import info from './info'

export default {
	name: 'systemApiLog',
	components: {
		info
	},
	data() {
		return {
			infoDrawer: false,
			current: null,
			apiObj: this.$API.system.apiLog.list,
			methodOptions: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
			search: {
				method: '',
				range: []
			},
			shortcuts: [
				{text: '最近1小时', value: () => [new Date(Date.now() - 3600 * 1000), new Date()]},
				{text: '今天', value: () => { const start = new Date(); start.setHours(0, 0, 0, 0); return [start, new Date()] }},
				{text: '最近7天', value: () => [new Date(Date.now() - 7 * 86400 * 1000), new Date()]}
			]
		}
	},
	computed: {
		drawerTitle() {
			return this.current ? `接口日志 #${this.current.id}` : '日志详情'
		}
	},
	methods: {
		buildParams() {
			const range = this.search.range || []
			return {
				method: this.search.method || '',
				start_time: range[0] || '',
				end_time: range[1] || ''
			}
		},
		upsearch() {
			this.$refs.table.reload(this.buildParams())
		},
		reset() {
			this.search.method = ''
			this.search.range = []
			this.$refs.table.reload({})
		},
		refresh() {
			this.$refs.table.refresh()
		},
		chipClass(method) {
			return 'is-' + String(method || '').toLowerCase()
		},
		jsonPreview(value, max = 140) {
			if (value === null || value === undefined || value === '') return '-'
			let text = typeof value === 'string' ? value : JSON.stringify(value)
			text = text.replace(/\s+/g, ' ')
			return text.length > max ? text.slice(0, max) + '…' : text
		},
		duration(row) {
			if (!row.create_at || !row.return_at) return null
			const start = new Date(String(row.create_at).replace(/-/g, '/')).getTime()
			const end = new Date(String(row.return_at).replace(/-/g, '/')).getTime()
			if (!start || !end) return null
			return Math.max(0, end - start)
		},
		returnSub(row) {
			if (!row.return_at) return '未记录返回时间'
			const ret = String(row.return_at)
			const sameDay = String(row.create_at || '').slice(0, 10) === ret.slice(0, 10)
			return '返回 ' + (sameDay ? ret.slice(11) : ret)
		},
		costText(row) {
			const ms = this.duration(row)
			if (ms === null) return '-'
			return ms < 1000 ? ms + ' ms' : (ms / 1000).toFixed(2) + ' s'
		},
		costClass(row) {
			const ms = this.duration(row)
			if (ms === null) return ''
			if (ms < 200) return 'is-fast'
			if (ms < 1000) return ''
			if (ms < 3000) return 'is-slow'
			return 'is-bad'
		},
		rowClick(row) {
			this.current = row
			this.infoDrawer = true
			this.$nextTick(() => {
				this.$refs.info.setData(row)
			})
		}
	}
}
</script>
