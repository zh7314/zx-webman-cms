<template>
	<div class="sceditor">
		<Editor v-model="contentValue" :init="init" :disabled="disabled" :placeholder="placeholder" :tinymce-script-src="tinymceScriptSrc" @onClick="onClick" />
	</div>
</template>

<script>
	import API from "@/api";
	import Editor from '@tinymce/tinymce-vue'

	// TinyMCE 改为自托管按需加载：编辑器运行时才加载 tinymce.min.js，
	// 主题/图标/插件由 TinyMCE 依据 base_url 按配置分别请求，
	// 相关静态文件由 scripts/sync-tinymce.mjs 从 node_modules 同步到 public/tinymce

	export default {
		components: {
			Editor
		},
		props: {
			modelValue: {
				type: String,
				default: ""
			},
			placeholder: {
				type: String,
				default: ""
			},
			height: {
				type: Number,
				default: 300,
			},
			disabled: {
				type: Boolean,
				default: false
			},
			plugins: {
				type: [String, Array],
				default: 'code image media link preview table quickbars template pagebreak lists advlist'
			},
			toolbar: {
				type: [String, Array],
				default: 'undo redo |  forecolor backcolor bold italic underline strikethrough link | blocks fontfamily fontsize | \
					alignleft aligncenter alignright alignjustify | outdent indent | numlist bullist | pagebreak | \
					image media table template preview | code selectall'
			},
			templates: {
				type: Array,
				default: () => []
			},
			options: {
				type: Object,
				default: () => {}
			}
		},
		data() {
			// 编辑器资源目录：跟随 index.html 所在位置，兼容根目录与多级目录部署
			const base = new URL('tinymce', document.baseURI).href.replace(/\/+$/, '')
			return {
				tinymceScriptSrc: `${base}/tinymce.min.js`,
				init: {
					base_url: base,
					language_url: `${base}/langs/zh_CN.js`,
					language: 'zh_CN',
					skin_url: `${base}/skins/ui/oxide`,
					content_css: `${base}/skins/content/default/content.css`,
					menubar: false,
					statusbar: true,
					plugins: this.plugins,
					toolbar: this.toolbar,
					toolbar_mode: 'sliding',
					font_size_formats: '12px 14px 16px 18px 22px 24px 36px 72px',
					height: this.height,
					placeholder: this.placeholder,
					branding: false,
					resize: true,
					elementpath: true,
					content_style: "",
					templates: this.templates,
					quickbars_selection_toolbar: 'forecolor backcolor bold italic underline strikethrough link',
					quickbars_image_toolbar: 'alignleft aligncenter alignright',
					quickbars_insert_toolbar: false,
					image_caption: true,
					image_advtab: true,
					convert_urls: false,
					images_upload_handler: function(blobInfo) {
						return new Promise((resolve, reject) => {
							const data = new FormData();
							data.append("file", blobInfo.blob() ,blobInfo.filename());
							API.common.upload.post(data).then((res) => {
								resolve(res.data.src)
							}).catch(() => {
								reject("Image upload failed")
							})
						})
					},
					setup: function(editor) {
						editor.on('init', function() {
							this.getBody().style.fontSize = '14px';
						})
						editor.on('OpenWindow', function(e) {
							//FIX 编辑器在el-drawer中，编辑器的弹框无法获得焦点
							var D = document.querySelector('.el-drawer.open')
							var E = e.target.editorContainer
							if(D && D.contains(E)){
								var nowDA = document.activeElement
								setTimeout(()=>{
									document.activeElement.blur()
									nowDA.focus()
								},0)
							}
						})
					},
					...this.options
				},
				contentValue: this.modelValue
			}
		},
		watch: {
			modelValue(val) {
				this.contentValue = val
			},
			contentValue(val){
				this.$emit('update:modelValue', val);
			}
		},
		methods: {
			onClick(e){
				// tinymce 由脚本按需加载后挂在全局，此处回传给调用方
				this.$emit('onClick', e, window.tinymce)
			}
		}
	}
</script>

<style>
</style>
