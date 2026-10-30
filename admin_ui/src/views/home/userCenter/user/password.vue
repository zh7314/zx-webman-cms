<template>
	<div class="uc-card">
		<div class="uc-card-head">
			<div>
				<h3>修改密码</h3>
				<p>密码更新成功后，您需要重新登录</p>
			</div>
		</div>
		<el-form ref="form" :model="form" :rules="rules" label-position="top" class="uc-form" @closed="$emit('closed')">
			<el-form-item label="当前密码" prop="userPassword">
				<el-input v-model="form.userPassword" type="password" show-password
						  placeholder="请输入当前密码"></el-input>
				<div class="form-tip">必须提供当前登录用户密码才能进行更改</div>
			</el-form-item>
			<el-form-item label="新密码" prop="newPassword">
				<el-input v-model="form.newPassword" type="password" show-password
						  placeholder="请输入新密码"></el-input>
				<sc-password-strength v-model="form.newPassword"></sc-password-strength>
				<div class="form-tip">请输入包含英文、数字的 8 位以上密码</div>
			</el-form-item>
			<el-form-item label="确认新密码" prop="confirmNewPassword">
				<el-input v-model="form.confirmNewPassword" type="password" show-password
						  placeholder="请再次输入新密码"></el-input>
			</el-form-item>
			<el-form-item>
				<el-button type="primary" :loading="isSaveing" @click="save">保存密码</el-button>
			</el-form-item>
		</el-form>
	</div>
</template>

<script>
import scPasswordStrength from '@/components/scPasswordStrength'

export default {
	components: {
		scPasswordStrength
	},
	emits: ['success', 'closed'],
	data() {
		return {
			isSaveing: false,
			form: {
				userPassword: "",
				newPassword: "",
				confirmNewPassword: ""
			},
			rules: {
				userPassword: [
					{required: true, message: '请输入当前密码'}
				],
				newPassword: [
					{required: true, message: '请输入新密码'}
				],
				confirmNewPassword: [
					{required: true, message: '请再次输入新密码'},
					{
						validator: (rule, value, callback) => {
							if (value !== this.form.newPassword) {
								callback(new Error('两次输入密码不一致'));
							} else {
								callback();
							}
						}
					}
				]
			}
		}
	},
	methods: {
		async save() {
			this.$refs.form.validate(async valid => {
				if (!valid) return
				this.isSaveing = true
				try {
					var res = await this.$API.system.admin.changePwd.post(this.form)
					if (res.code == 200) {
						this.$message.success(res.msg)
						this.$alert("密码修改成功，是否跳转至登录页使用新密码登录", "修改成功", {
							type: 'success',
							center: true
						}).then(() => {
							this.$router.replace({path: '/login'})
						}).catch(() => {
						})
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
