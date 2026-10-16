<template>
	<div ref="scEcharts" :style="{height:height, width:width}"></div>
</template>

<script>
	// 按需引入 echarts：只注册当前项目图表用到的图表类型与组件，
	// 若后续需要新增图表(如雷达图、地图、仪表盘)，在此追加对应模块即可：
	// 	图表类型：import { RadarChart, GaugeChart, MapChart } from 'echarts/charts'
	// 	组件：import { DataZoomComponent, ToolboxComponent, VisualMapComponent } from 'echarts/components'
	// 	扩展：import { LegendScroll } from 'echarts/components'（滚动图例等）、'echarts/renderers' 下的 SVGRenderer
	import * as echarts from 'echarts/core';
	import { BarChart, LineChart, PieChart } from 'echarts/charts';
	import {
		GridComponent,
		TooltipComponent,
		TitleComponent,
		LegendComponent,
		DatasetComponent,
		TransformComponent
	} from 'echarts/components';
	import { LabelLayout, UniversalTransition } from 'echarts/features';
	import { CanvasRenderer } from 'echarts/renderers';
	import T from './echarts-theme-T.js';

	echarts.use([
		BarChart,
		LineChart,
		PieChart,
		GridComponent,
		TooltipComponent,
		TitleComponent,
		LegendComponent,
		DatasetComponent,
		TransformComponent,
		LabelLayout,
		UniversalTransition,
		CanvasRenderer
	]);
	echarts.registerTheme('T', T);
	const unwarp = (obj) => obj && (obj.__v_raw || obj.valueOf() || obj);

	export default {
		name: "scEcharts",
		props: {
			height: { type: String, default: "100%" },
			width: { type: String, default: "100%" },
			nodata: {type: Boolean, default: false },
			option: { type: Object, default: () => {} }
		},
		data() {
			return {
				isActivat: false,
				myChart: null
			}
		},
		watch: {
			option: {
				deep:true,
				handler (v) {
					unwarp(this.myChart).setOption(v);
				}
			}
		},
		computed: {
			myOptions: function() {
				return this.option || {};
			}
		},
		activated(){
			if(!this.isActivat){
				this.$nextTick(() => {
					this.myChart.resize()
				})
			}
		},
		deactivated(){
			this.isActivat = false;
		},
		mounted(){
			this.isActivat = true;
			this.$nextTick(() => {
				this.draw();
			})
		},
		methods: {
			draw(){
				var myChart = echarts.init(this.$refs.scEcharts, 'T');
				myChart.setOption(this.myOptions);
				this.myChart = myChart;
				window.addEventListener('resize', () => myChart.resize());
			}
		}
	}
</script>
