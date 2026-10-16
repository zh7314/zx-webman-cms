<!--
 * @Descripttion: 生成二维码组件
 * @version: 2.0
 * @Author: sakuya
 * @Date: 2021年12月20日14:22:20
 * @LastEditors:
 * @LastEditTime:
-->

<template>
	<img ref="img"/>
</template>

<script>
	import QRCode from "qrcode"

	export default {
		props: {
			text: { type: String, required: true, default: "" },
			size: { type: Number, default: 100 },
			logo: { type: String, default: "" },
			logoSize: { type: Number, default: 30 },
			logoPadding: { type: Number, default: 5 },
			colorDark: { type: String, default: "#000000" },
			colorLight: { type: String, default: "#ffffff" },
			correctLevel: { type: Number, default: 2 },
		},
		watch:{
			text(){
				this.draw()
			}
		},
		mounted() {
			this.draw()
		},
		methods: {
			//创建原始二维码canvas
			async create(){
				const canvas = document.createElement("canvas")
				await QRCode.toCanvas(canvas, String(this.text), {
					width: this.size,
					height: this.size,
					margin: 0,
					color: {
						dark: this.colorDark,
						light: this.colorLight
					},
					//qrcodejs 的错误纠正级别编码为 L:1 M:0 Q:3 H:2，此处转换为 qrcode 的字符枚举
					errorCorrectionLevel: {0: "M", 1: "L", 2: "H", 3: "Q"}[this.correctLevel] || "H"
				})
				return canvas
			},
			//绘制LOGO
			drawLogo(canvas){
				return new Promise((resolve) => {
					var logo = new Image()
					logo.onload = ()=>{
						var ctx = canvas.getContext("2d")
						const logoPos = (this.size - this.logoSize) / 2
						const rectSize = this.logoSize + this.logoPadding
						const rectPos = (this.size - rectSize) / 2
						ctx.fillStyle = this.colorLight
						ctx.fillRect(rectPos, rectPos, rectSize, rectSize)
						ctx.drawImage(logo, logoPos, logoPos, this.logoSize, this.logoSize)
						resolve()
					}
					logo.onerror = ()=> resolve()
					logo.src = this.logo
				})
			},
			async draw(){
				const canvas = await this.create()
				if(this.logo){
					await this.drawLogo(canvas)
				}
				this.$refs.img.src = canvas.toDataURL("image/png")
			},
		}
	}
</script>

<style>
</style>
