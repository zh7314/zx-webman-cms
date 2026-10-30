<template>
	<div class="jn-node">
		<div class="jn-line" :class="{'is-container': isContainer}" :style="{paddingLeft: depth * 14 + 'px'}" @click="onRowClick">
			<span class="jn-caret" :class="{'is-open': expanded, 'is-leaf': !isContainer}" @click.stop="toggle"></span>
			<span v-if="hasName" class="jn-key" :class="{'is-index': isKeyIndex}">{{ keyLabel }}</span>
			<span v-if="hasName" class="jn-colon">:</span>
			<span v-if="parsedFromString" class="jn-badge">json</span>
			<template v-if="isContainer">
				<span class="jn-brace">{{ openChar }}</span>
				<template v-if="!expanded">
					<span class="jn-count">{{ sizeLabel }}</span>
					<span class="jn-brace">{{ closeChar }}</span>
					<span v-if="!isLast" class="jn-comma">,</span>
				</template>
			</template>
			<template v-else>
				<span class="jn-val" :class="[typeClass, {'is-truncated': canToggleFull}]" :title="canToggleFull ? '点击展开/收起完整内容' : ''">{{ display }}</span>
				<span v-if="!isLast" class="jn-comma">,</span>
			</template>
		</div>
		<template v-if="isContainer && expanded">
			<json-node
				v-for="(item, idx) in entries"
				:key="item[0]"
				:name="item[0]"
				:is-key-index="isArray"
				:value="item[1]"
				:depth="depth + 1"
				:is-last="idx === entries.length - 1"
				:expand-state="expandState"
				:default-expand-depth="defaultExpandDepth"
			/>
			<div class="jn-line" :style="{paddingLeft: depth * 14 + 'px'}">
				<span class="jn-caret is-leaf"></span>
				<span class="jn-brace">{{ closeChar }}</span>
				<span v-if="!isLast" class="jn-comma">,</span>
			</div>
		</template>
	</div>
</template>

<script>
import { tryParseJson, isContainer } from './utils'

export default {
	name: 'jsonNode',
	props: {
		value: { type: null, default: null },
		name: { type: [String, Number], default: null },
		isKeyIndex: { type: Boolean, default: false },
		depth: { type: Number, default: 0 },
		isLast: { type: Boolean, default: true },
		expandState: { type: Object, default: () => ({ tick: 0, mode: 'default' }) },
		defaultExpandDepth: { type: Number, default: 2 }
	},
	data() {
		return {
			expanded: true,
			showFull: false
		}
	},
	computed: {
		parsed() {
			return tryParseJson(this.value)
		},
		parsedFromString() {
			return typeof this.value === 'string' && this.parsed !== this.value
		},
		isContainer() {
			return isContainer(this.parsed)
		},
		isArray() {
			return Array.isArray(this.parsed)
		},
		entries() {
			return this.isContainer ? Object.entries(this.parsed) : []
		},
		openChar() {
			return this.isArray ? '[' : '{'
		},
		closeChar() {
			return this.isArray ? ']' : '}'
		},
		sizeLabel() {
			const len = this.entries.length
			if (!len) return '空'
			return this.isArray ? `${len} 项` : `${len} 个字段`
		},
		hasName() {
			return this.name !== null && this.name !== undefined && this.name !== ''
		},
		keyLabel() {
			return this.isKeyIndex ? this.name : JSON.stringify(String(this.name))
		},
		typeClass() {
			const v = this.parsed
			if (v === null) return 'is-null'
			if (typeof v === 'string') return 'is-string'
			if (typeof v === 'number') return 'is-number'
			if (typeof v === 'boolean') return 'is-boolean'
			return 'is-string'
		},
		canToggleFull() {
			return typeof this.parsed === 'string' && this.parsed.length > 220
		},
		display() {
			const v = this.parsed
			if (typeof v === 'string') {
				const text = !this.showFull && v.length > 220 ? v.slice(0, 220) + '…' : v
				return '"' + text.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"'
			}
			if (v === null) return 'null'
			if (v === undefined) return 'undefined'
			return String(v)
		}
	},
	watch: {
		'expandState.tick'() {
			this.applyExpandMode()
		}
	},
	created() {
		this.applyExpandMode()
	},
	methods: {
		applyExpandMode() {
			const state = this.expandState || {}
			if (state.mode === 'all') {
				this.expanded = this.isContainer
			} else if (state.mode === 'none') {
				this.expanded = false
			} else {
				this.expanded = this.depth < this.defaultExpandDepth
			}
		},
		toggle() {
			if (this.isContainer) this.expanded = !this.expanded
		},
		onRowClick() {
			if (this.isContainer) {
				this.toggle()
			} else if (this.canToggleFull) {
				this.showFull = !this.showFull
			}
		}
	}
}
</script>

<style scoped>
.jn-line {
	display: flex;
	align-items: flex-start;
	padding-right: 10px;
	line-height: 22px;
	border-radius: 4px;
}
.jn-line.is-container {
	cursor: pointer;
}
.jn-line:hover {
	background: var(--el-fill-color-light);
}
.jn-caret {
	width: 16px;
	height: 22px;
	flex: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 9px;
	color: var(--el-text-color-placeholder);
	cursor: pointer;
	transition: transform 0.15s ease;
}
.jn-caret::before {
	content: '▶';
}
.jn-caret.is-open {
	transform: rotate(90deg);
}
.jn-caret.is-leaf {
	visibility: hidden;
}
.jn-key {
	color: var(--el-color-primary);
	margin-right: 4px;
	word-break: break-all;
}
.jn-key.is-index {
	color: var(--el-text-color-placeholder);
}
.jn-colon {
	color: var(--el-text-color-secondary);
	margin-right: 4px;
}
.jn-brace {
	color: var(--el-text-color-secondary);
}
.jn-comma {
	color: var(--el-text-color-placeholder);
}
.jn-count {
	margin: 0 5px;
	padding: 0 7px;
	font-size: 11px;
	line-height: 17px;
	border-radius: 9px;
	background: var(--el-fill-color-dark);
	color: var(--el-text-color-secondary);
}
.jn-badge {
	margin-right: 5px;
	padding: 0 5px;
	font-size: 10px;
	line-height: 15px;
	border-radius: 4px;
	background: var(--el-color-primary-light-9);
	color: var(--el-color-primary);
}
.jn-val {
	word-break: break-all;
	white-space: pre-wrap;
}
.jn-val.is-string {
	color: var(--el-color-success);
}
.jn-val.is-number {
	color: var(--el-color-warning);
}
.jn-val.is-boolean {
	color: var(--el-color-danger);
}
.jn-val.is-null {
	color: var(--el-text-color-placeholder);
	font-style: italic;
}
.jn-val.is-truncated {
	cursor: pointer;
}
</style>
