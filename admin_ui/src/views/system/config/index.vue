<template>
	<el-container>
		<el-header>
			<div class="left-panel">
				<el-button type="primary" icon="el-icon-plus" @click="openForm()">新增配置</el-button>
				<span class="page-tip">系统键值配置，前台接口可按名称读取</span>
			</div>
			<div class="right-panel">
				<div class="right-panel-search">
					<el-input v-model="search.name" placeholder="配置名称" clearable style="width: 180px" @keyup.enter="upsearch"></el-input>
					<el-input v-model="search.value" placeholder="配置值" clearable style="width: 180px" @keyup.enter="upsearch"></el-input>
					<el-button type="primary" icon="el-icon-search" @click="upsearch">搜索</el-button>
					<el-button @click="reset">重置</el-button>
				</div>
			</div>
		</el-header>
		<el-main class="nopadding">
			<scTable ref="table" :apiObj="apiObj" row-key="id" border stripe>
				<el-table-column label="ID" prop="id" width="70"></el-table-column>
				<el-table-column label="配置名称" prop="name" min-width="180" show-overflow-tooltip>
					<template #default="scope">
						<span class="config-name">{{ scope.row.name || '-' }}</span>
					</template>
				</el-table-column>
				<el-table-column label="配置值" prop="value" min-width="320" show-overflow-tooltip>
					<template #default="scope">
						<span class="config-value">{{ scope.row.value || '-' }}</span>
					</template>
				</el-table-column>
				<el-table-column label="创建时间" prop="create_at" width="170"></el-table-column>
				<el-table-column label="更新时间" prop="update_at" width="170"></el-table-column>
				<el-table-column label="操作" fixed="right" width="140" align="center">
					<template #default="scope">
						<el-button-group>
							<el-button text type="primary" size="small" @click="openForm(scope.row)">编辑</el-button>
							<el-popconfirm title="确定删除该配置吗？" @confirm="del(scope.row)">
								<template #reference>
									<el-button text type="danger" size="small">删除</el-button>
								</template>
							</el-popconfirm>
						</el-button-group>
					</template>
				</el-table-column>
			</scTable>
		</el-main>
	</el-container>

	<el-dialog v-model="dialog" :title="form.id ? '编辑配置' : '新增配置'" width="520px" class="entity-dialog" align-center destroy-on-close>
		<el-form ref="formRef" :model="form" :rules="rules" label-position="top" class="entity-form" @submit.prevent>
			<el-form-item label="配置名称" prop="name">
				<el-input v-model="form.name" maxlength="50" placeholder="例如 site_title"></el-input>
			</el-form-item>
			<el-form-item label="配置值" prop="value">
				<el-input v-model="form.value" type="textarea" :autosize="{minRows: 4, maxRows: 10}" maxlength="500"
						  show-word-limit placeholder="配置内容"></el-input>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="dialog = false">取消</el-button>
			<el-button type="primary" :loading="saving" @click="submit">保存</el-button>
		</template>
	</el-dialog>
</template>

<script>
export default {
	name: 'config',
	data() {
		return {
			apiObj: this.$API.system.config.list,
			search: { name: '', value: '' },
			dialog: false,
			saving: false,
			form: { id: null, name: '', value: '' },
			rules: {
				name: [{ required: true, message: '请输入配置名称', trigger: 'blur' }],
				value: [{ required: true, message: '请输入配置值', trigger: 'blur' }]
			}
		}
	},
	methods: {
		openForm(row) {
			this.form = row
				? { id: row.id, name: row.name, value: row.value }
				: { id: null, name: '', value: '' }
			this.dialog = true
			this.$nextTick(() => {
				if (this.$refs.formRef) this.$refs.formRef.clearValidate()
			})
		},
		submit() {
			this.$refs.formRef.validate(async valid => {
				if (!valid) return
				this.saving = true
				try {
					const api = this.form.id ? this.$API.system.config.save : this.$API.system.config.add
					const res = await api.post(this.form)
					if (res.code === 200) {
						this.dialog = false
						this.$refs.table.refresh()
						this.$message.success('保存成功')
					} else {
						this.$alert(res.msg, '提示', { type: 'error' })
					}
				} finally {
					this.saving = false
				}
			})
		},
		async del(row) {
			const res = await this.$API.system.config.delete.post({ id: row.id })
			if (res.code === 200) {
				this.$refs.table.refresh()
				this.$message.success('删除成功')
			} else {
				this.$alert(res.msg, '提示', { type: 'error' })
			}
		},
		upsearch() {
			this.$refs.table.upData(this.search)
		},
		reset() {
			this.search = { name: '', value: '' }
			this.$refs.table.upData(this.search)
		}
	}
}
</script>

<style scoped>
.page-tip {font-size: 12px;color: var(--el-text-color-secondary);}
.config-name {font-weight: 500;color: var(--el-text-color-primary);}
.config-value {font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;font-size: 12.5px;color: var(--el-text-color-regular);}
</style>
