<template>
	<div class="log-detail">
		<div class="log-hero">
			<div class="log-hero-top">
				<span class="method-chip" :class="chipClass">{{ detail.method || '-' }}</span>
				<span class="log-hero-path">{{ detail.url || '-' }}</span>
			</div>
			<div class="log-hero-meta">
				<div class="log-meta-item"><span>请求 IP</span>{{ detail.ip || '-' }}</div>
				<div class="log-meta-item"><span>请求时间</span>{{ detail.create_at || '-' }}</div>
				<div class="log-meta-item"><span>返回时间</span>{{ detail.return_at || '-' }}</div>
				<div class="log-meta-item"><span>耗时</span>{{ costText }}</div>
				<div class="log-meta-item"><span>日志 ID</span>#{{ detail.id }}</div>
			</div>
		</div>

		<el-tabs v-model="tab" class="log-tabs" style="margin-top: 18px;">
			<el-tab-pane label="请求参数" name="params" lazy>
				<json-viewer :value="detail.params" max-height="calc(100vh - 360px)" />
			</el-tab-pane>
			<el-tab-pane label="请求头" name="header" lazy>
				<json-viewer :value="detail.header" max-height="calc(100vh - 360px)" />
			</el-tab-pane>
			<el-tab-pane label="返回数据" name="data" lazy>
				<json-viewer :value="detail.data" max-height="calc(100vh - 360px)" />
			</el-tab-pane>
		</el-tabs>
	</div>
</template>

<script>
import jsonViewer from '@/components/jsonViewer'

export default {
	name: 'apiLogInfo',
	components: {
		jsonViewer
	},
	data() {
		return {
			detail: {},
			tab: 'params'
		}
	},
	computed: {
		chipClass() {
			return 'is-' + String(this.detail.method || '').toLowerCase()
		},
		costText() {
			const ms = this.duration
			if (ms === null) return '-'
			return ms < 1000 ? ms + ' ms' : (ms / 1000).toFixed(2) + ' s'
		},
		duration() {
			const row = this.detail
			if (!row.create_at || !row.return_at) return null
			const start = new Date(String(row.create_at).replace(/-/g, '/')).getTime()
			const end = new Date(String(row.return_at).replace(/-/g, '/')).getTime()
			if (!start || !end) return null
			return Math.max(0, end - start)
		}
	},
	methods: {
		setData(data) {
			this.detail = data || {}
			this.tab = 'params'
		}
	}
}
</script>
