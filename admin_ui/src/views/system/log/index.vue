<template>
	<el-container>
		<el-main class="nopadding">
			<el-container>
				<el-header>
					<div class="left-panel">
						<el-button icon="el-icon-refresh" @click="refresh">刷新</el-button>
						<span class="log-tip">单击任意行查看完整日志与 JSON 详情</span>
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
						<el-table-column label="接口" min-width="280">
							<template #default="scope">
								<div class="log-path">{{ scope.row.url || scope.row.path || '-' }}</div>
								<div class="log-sub">{{ scope.row.route_desc ? scope.row.route_desc + ' · ' : '' }}{{ scope.row.path }}</div>
							</template>
						</el-table-column>
						<el-table-column label="请求参数" min-width="180">
							<template #default="scope">
								<span class="log-json">{{ jsonPreview(scope.row.data) }}</span>
							</template>
						</el-table-column>
						<el-table-column label="管理员" width="120">
							<template #default="scope">
								<div>{{ scope.row.admin_name || '-' }}</div>
								<div class="log-sub">{{ scope.row.request_ip }}</div>
							</template>
						</el-table-column>
						<el-table-column label="请求时间" prop="create_at" width="160"></el-table-column>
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
	name: 'systemLog',
	components: {
		info
	},
	data() {
		return {
			infoDrawer: false,
			current: null,
			apiObj: this.$API.system.adminLog.list,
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
			return this.current ? `系统日志 #${this.current.id}` : '日志详情'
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
