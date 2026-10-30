<template>
	<el-dialog :title="title" v-model="visible" width="920px" class="entity-dialog" align-center destroy-on-close
			   @closed="$emit('closed')">
		<el-form class="entity-form" :model="form" :rules="rules" ref="dialogForm" label-position="top">

			<section class="form-section">
				<div class="form-section-head">
					<span class="form-section-title">基本信息</span>
					<span class="form-section-desc">标题、分类与前台展示名称</span>
				</div>
				<div class="form-grid">
					<el-form-item class="span-2" label="标题" prop="title">
						<el-input v-model="form.title" placeholder="请输入新闻标题" clearable maxlength="120"
								  show-word-limit></el-input>
					</el-form-item>
					<el-form-item label="分类" prop="news_cate_id">
						<el-cascader v-model="form.news_cate_id" :options="options" :props="props"
									 :show-all-levels="false" clearable placeholder="请选择所属分类"
									 style="width: 100%;"></el-cascader>
					</el-form-item>
					<el-form-item label="短标题" prop="short_title">
						<el-input v-model="form.short_title" placeholder="列表页或移动端展示的简短标题" clearable
								  maxlength="60"></el-input>
					</el-form-item>
				</div>
			</section>

			<section class="form-section">
				<div class="form-section-head">
					<span class="form-section-title">媒体素材</span>
					<span class="form-section-desc">封面图与文章配图</span>
				</div>
				<div class="form-grid">
					<el-form-item label="封面图片" prop="pic">
						<sc-upload v-model="form.pic" title="上传封面"></sc-upload>
						<div class="form-tip">建议尺寸 750 × 420，支持 jpg / png / webp</div>
					</el-form-item>
					<el-form-item label="图片集" prop="pics">
						<sc-upload-multiple v-model="form.pics" draggable :limit="5"
											tip="最多上传5个文件,单个文件不要超过10M,请上传图像格式文件"></sc-upload-multiple>
					</el-form-item>
				</div>
			</section>

			<section class="form-section">
				<div class="form-section-head">
					<span class="form-section-title">正文内容</span>
					<span class="form-section-desc">支持图文混排，保存后同步到前台页面</span>
				</div>
				<div class="form-grid">
					<el-form-item class="span-2" label="内容" prop="content">
						<sc-editor v-model="form.content" placeholder="请输入正文内容" :height="360"></sc-editor>
					</el-form-item>
				</div>
			</section>

			<section class="form-section">
				<div class="form-section-head">
					<span class="form-section-title">SEO 设置</span>
					<span class="form-section-desc">用于搜索引擎收录，留空则使用标题</span>
				</div>
				<div class="form-grid">
					<el-form-item label="SEO 标题" prop="seo_title">
						<el-input v-model="form.seo_title" placeholder="留空则使用新闻标题" clearable
								  maxlength="100" show-word-limit></el-input>
					</el-form-item>
					<el-form-item label="SEO 关键词" prop="seo_keyword">
						<el-input v-model="form.seo_keyword" placeholder="多个关键词用英文逗号分隔" clearable
								  maxlength="100"></el-input>
					</el-form-item>
					<el-form-item class="span-2" label="SEO 描述" prop="seo_description">
						<el-input v-model="form.seo_description" type="textarea" :rows="3"
								  placeholder="简要概括文章内容，建议 80 字以内" maxlength="200"
								  show-word-limit></el-input>
					</el-form-item>
				</div>
			</section>

			<section class="form-section">
				<div class="form-section-head">
					<span class="form-section-title">发布设置</span>
					<span class="form-section-desc">可见时间、终端、语言与排序</span>
				</div>
				<div class="form-grid">
					<el-form-item label="是否显示" prop="is_show">
						<el-radio-group v-model="form.is_show">
							<el-radio :value="10">显示</el-radio>
							<el-radio :value="20">隐藏</el-radio>
						</el-radio-group>
					</el-form-item>
					<el-form-item label="所属平台" prop="platform">
						<el-cascader v-model="form.platform" :options="platform.list" :props="platform.props"
									 :show-all-levels="false" clearable placeholder="请选择所属平台"
									 style="width: 100%;"></el-cascader>
					</el-form-item>
					<el-form-item label="显示开始时间" prop="start_time">
						<el-date-picker v-model="form.start_time" type="datetime" placeholder="不设置则立即可见"
										value-format="YYYY-MM-DD HH:mm:ss" style="width: 100%;"/>
					</el-form-item>
					<el-form-item label="显示结束时间" prop="end_time">
						<el-date-picker v-model="form.end_time" type="datetime" placeholder="不设置则长期可见"
										value-format="YYYY-MM-DD HH:mm:ss" style="width: 100%;"/>
					</el-form-item>
					<el-form-item label="语言类型" prop="lang">
						<el-cascader v-model="form.lang" :options="lang.list" :props="lang.props"
									 :show-all-levels="false" clearable placeholder="请选择语言类型"
									 style="width: 100%;"></el-cascader>
					</el-form-item>
					<el-form-item label="排序" prop="sort">
						<el-input-number v-model="form.sort" controls-position="right" :min="0"
										 style="width: 100%;"></el-input-number>
						<div class="form-tip">数值越小越靠前</div>
					</el-form-item>
				</div>
			</section>

		</el-form>
		<template #footer>
			<el-button @click="visible=false">取 消</el-button>
			<el-button type="primary" :loading="submitting" @click="submit()">保 存</el-button>
		</template>
	</el-dialog>
</template>

<script>
import {defineAsyncComponent} from 'vue';

const scEditor = defineAsyncComponent(() => import('@/components/scEditor'));
export default {
	components: {
		scEditor
	},
	emits: ['success', 'closed'],
	data() {
		return {
			platform: {
				list: [],
				checked: [],
				props: {
					value: "value",
					emitPath: false,
					checkStrictly: true,
					label: "name"
				}
			},
			lang: {
				list: [],
				checked: [],
				props: {
					value: "value",
					emitPath: false,
					checkStrictly: true,
					label: "name"
				}
			},
			title: '编辑新闻',
			visible: false,
			submitting: false,
			form: {},
			//验证规则
			rules: {
				title: [
					{required: true, message: '请输入新闻标题'}
				],
				news_cate_id: [
					{required: true, message: '请选择所属分类'}
				],
				platform: [
					{required: true, message: '请选择所属平台'}
				],
				lang: [
					{required: true, message: '请选择语言类型'}
				]
			},
			//所需数据选项
			options: [],
			props: {
				value: "id",
				emitPath: false,
				checkStrictly: true,
				label: "name"
			}
		}
	},
	mounted() {
		this.getLang()
		this.getPlatform()
		this.getNewsCate()
	},
	methods: {
		async getLang() {
			var res = await this.$API.website.lang.list.get()
			if (res.code == 200) {

				this.lang.list = res.data.list
			} else {
				this.$alert(res.msg, "提示", {type: 'error'})
			}
		},
		async getPlatform() {
			var res = await this.$API.website.platform.list.get()
			if (res.code == 200) {
				this.platform.list = res.data.list
			} else {
				this.$alert(res.msg, "提示", {type: 'error'})
			}
		},
		//显示
		open() {
			this.visible = true;
			return this
		},
		//加载树数据
		async getNewsCate() {
			var res = await this.$API.website.newsCate.getTree.get();
			this.options = res.data ?? [];
		},
		//表单提交方法
		submit() {
			this.$refs.dialogForm.validate(async (valid) => {
				if (valid) {
					this.submitting = true
					try {
						var res = await this.$API.website.news.save.post(this.form);
						if (res.code == 200) {
							this.$emit('success', this.form)
							this.visible = false;
							this.$message.success("操作成功")
						} else {
							this.$alert(res.msg, "提示", {type: 'error'})
						}
					} finally {
						this.submitting = false
					}
				}
			})
		},
		//表单注入数据
		setData(data) {
			//可以和上面一样单个注入，也可以像下面一样直接合并进去
			Object.assign(this.form, data)
		}
	}
}
</script>

<style scoped>
</style>
