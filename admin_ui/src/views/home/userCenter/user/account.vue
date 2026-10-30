<template>
	<div class="uc-card">
		<div class="uc-card-head">
			<div>
				<h3>个人信息</h3>
				<p>更新您的账号资料，保存后立即生效</p>
			</div>
		</div>
		<el-form ref="form" :model="form" :rules="rules" label-position="top" class="uc-form">
			<el-form-item label="账号">
				<el-input v-model="form.name" disabled></el-input>
				<div class="form-tip">账号用于登录，系统不允许修改</div>
			</el-form-item>
			<el-form-item label="姓名" prop="real_name">
				<el-input v-model="form.real_name" placeholder="请输入姓名"></el-input>
			</el-form-item>
			<el-form-item label="性别">
				<el-select v-model="form.sex" placeholder="请选择" style="width: 100%">
					<el-option label="保密" value="10"></el-option>
					<el-option label="男" value="20"></el-option>
					<el-option label="女" value="30"></el-option>
				</el-select>
			</el-form-item>
			<el-form-item>
				<el-button type="primary" :loading="isSaveing" @click="save">保存修改</el-button>
			</el-form-item>
		</el-form>
	</div>
</template>

<script>
export default {
	mounted() {
		this.getUserInfo()
	},
	emits: ['success', 'closed'],
	data() {
		return {
			isSaveing: false,
			form: {
				name: "",
				real_name: "",
				sex: "10",
				about: ""
			},
			rules: {
				real_name: [
					{required: true, message: '请输入姓名', trigger: 'blur'}
				]
			}
		}
	},
	methods: {
		async getUserInfo() {
			var userInfo = this.$TOOL.data.get("USER_INFO")
			if (!userInfo) return

			var res = await this.$API.system.admin.getOne.post({id: userInfo.userId})
			if (res.code == 200) {
				Object.assign(this.form, res.data)
				this.form.sex = String(res.data.sex ?? 10)
				//防止重置密码
				this.form.password = null
			} else {
				this.$alert(res.msg, "提示", {type: 'error'})
			}
		},
		async save() {
			this.$refs.form.validate(async valid => {
				if (!valid) return
				this.isSaveing = true
				try {
					var res = await this.$API.system.admin.save.post(this.form)
					if (res.code == 200) {
						var userInfo = this.$TOOL.data.get("USER_INFO") || {}
						userInfo.userName = this.form.real_name
						this.$TOOL.data.set("USER_INFO", userInfo)
						this.$message.success("保存成功")
					} else {
						this.$alert(res.msg, "提示", {type: 'error'})
					}
				} finally {
					this.isSaveing = false
				}
			})
		}
	}
}
</script>
