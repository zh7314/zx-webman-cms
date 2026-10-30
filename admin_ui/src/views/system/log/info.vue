<template>
	<div class="log-detail">
		<div class="log-hero">
			<div class="log-hero-top">
				<span class="method-chip" :class="chipClass">{{ detail.method || '-' }}</span>
				<span class="log-hero-path">{{ detail.url || detail.path || '-' }}</span>
			</div>
			<div class="log-hero-meta">
				<div class="log-meta-item"><span>管理员</span>{{ detail.admin_name || '-' }}</div>
				<div class="log-meta-item"><span>请求 IP</span>{{ detail.request_ip || '-' }}</div>
				<div class="log-meta-item"><span>请求时间</span>{{ detail.create_at || '-' }}</div>
				<div class="log-meta-item"><span>日志 ID</span>#{{ detail.id }}</div>
			</div>
		</div>

		<div class="log-section">
			<json-viewer label="请求参数" :value="detail.data" max-height="calc(100vh - 430px)" :default-expand-depth="3" />
		</div>

		<div class="log-section">
			<div class="log-section-title">路由信息</div>
			<el-descriptions :column="1" border size="small">
				<el-descriptions-item label="路由名称">{{ detail.route_name || '-' }}</el-descriptions-item>
				<el-descriptions-item label="路由描述">{{ detail.route_desc || '-' }}</el-descriptions-item>
				<el-descriptions-item label="请求路径">{{ detail.url || '-' }}</el-descriptions-item>
				<el-descriptions-item label="完整 URL">{{ detail.path || '-' }}</el-descriptions-item>
			</el-descriptions>
		</div>
	</div>
</template>

<script>
import jsonViewer from '@/components/jsonViewer'

export default {
	name: 'adminLogInfo',
	components: {
		jsonViewer
	},
	data() {
		return {
			detail: {}
		}
	},
	computed: {
		chipClass() {
			return 'is-' + String(this.detail.method || '').toLowerCase()
		}
	},
	methods: {
		setData(data) {
			this.detail = data || {}
		}
	}
}
</script>
