<template>
	<div class="json-viewer">
		<div class="jv-head">
			<div class="jv-title">
				<span v-if="label">{{ label }}</span>
				<span class="jv-meta">{{ meta }}</span>
			</div>
			<div class="jv-actions">
				<template v-if="isJson">
					<el-button text size="small" @click="expandAll">展开</el-button>
					<el-button text size="small" @click="collapseAll">收起</el-button>
					<el-button text size="small" @click="raw = !raw">{{ raw ? '树形' : '原文' }}</el-button>
					<el-button v-if="raw" text size="small" @click="wrap = !wrap">{{ wrap ? '不换行' : '换行' }}</el-button>
				</template>
				<el-button text size="small" :disabled="!hasData" @click="copy">复制</el-button>
			</div>
		</div>
		<div v-if="!hasData" class="jv-empty">无数据</div>
		<div v-else-if="isJson && !raw" class="jv-body" :style="{maxHeight: maxHeight}">
			<json-node :value="parsed" :depth="0" :is-last="true" :expand-state="expandState" :default-expand-depth="defaultExpandDepth" />
		</div>
		<pre v-else class="jv-raw" :class="{'is-wrap': wrap}" :style="{maxHeight: maxHeight}">{{ rawText }}</pre>
	</div>
</template>

<script>
import jsonNode from './jsonNode'
import { tryParseJson, isContainer, stringifyForCopy, byteSize, formatSize, copyText } from './utils'

export default {
	name: 'jsonViewer',
	components: { jsonNode },
	props: {
		label: { type: String, default: '' },
		value: { type: null, default: null },
		maxHeight: { type: String, default: '420px' },
		defaultExpandDepth: { type: Number, default: 2 }
	},
	data() {
		return {
			raw: false,
			wrap: true,
			expandState: { tick: 0, mode: 'default' }
		}
	},
	computed: {
		parsed() {
			return tryParseJson(this.value)
		},
		isJson() {
			return isContainer(this.parsed)
		},
		hasData() {
			return this.value !== null && this.value !== undefined && this.value !== ''
		},
		rawText() {
			if (typeof this.value === 'string' && !this.isJson) return this.value
			try {
				return JSON.stringify(this.parsed, null, 2)
			} catch {
				return String(this.value)
			}
		},
		meta() {
			if (!this.hasData) return ''
			if (!this.isJson) return formatSize(byteSize(this.value)) + ' · 纯文本'
			const count = Array.isArray(this.parsed) ? this.parsed.length : Object.keys(this.parsed).length
			const unit = Array.isArray(this.parsed) ? '项' : '个字段'
			return formatSize(byteSize(this.value)) + ' · ' + count + ' ' + unit
		}
	},
	methods: {
		expandAll() {
			this.expandState.mode = 'all'
			this.expandState.tick++
		},
		collapseAll() {
			this.expandState.mode = 'none'
			this.expandState.tick++
		},
		async copy() {
			try {
				await copyText(stringifyForCopy(this.value))
				this.$message.success('已复制到剪贴板')
			} catch {
				this.$message.error('复制失败，请手动选择内容复制')
			}
		}
	}
}
</script>

<style scoped>
.json-viewer {
	border: 1px solid var(--el-border-color-lighter);
	border-radius: 10px;
	background: var(--el-bg-color);
	overflow: hidden;
}
.jv-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	min-height: 38px;
	padding: 6px 12px;
	background: var(--el-fill-color-lighter);
	border-bottom: 1px solid var(--el-border-color-lighter);
}
.jv-title {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 13px;
	font-weight: 600;
	color: var(--el-text-color-primary);
	min-width: 0;
}
.jv-meta {
	font-size: 11px;
	font-weight: 400;
	color: var(--el-text-color-secondary);
	white-space: nowrap;
}
.jv-actions {
	display: flex;
	align-items: center;
	flex: none;
}
.jv-actions .el-button {
	margin-left: 0;
	padding: 0 6px;
	height: 24px;
	font-size: 12px;
	font-weight: 400;
}
.jv-body {
	overflow: auto;
	padding: 8px 0;
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
	font-size: 12.5px;
}
.jv-raw {
	margin: 0;
	padding: 12px 14px;
	overflow: auto;
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
	font-size: 12.5px;
	line-height: 1.7;
	color: var(--el-text-color-regular);
	white-space: pre;
	tab-size: 2;
}
.jv-raw.is-wrap {
	white-space: pre-wrap;
	word-break: break-all;
}
.jv-empty {
	padding: 18px;
	text-align: center;
	font-size: 12px;
	color: var(--el-text-color-placeholder);
}
</style>
