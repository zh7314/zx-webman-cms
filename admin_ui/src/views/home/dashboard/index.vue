<template>
	<div class="dash" v-loading="loading">
		<section class="dash-hero">
			<div class="dash-hero__text">
				<div class="dash-hero__eyebrow">CONSOLE OVERVIEW</div>
				<h1>{{ greeting }}，{{ userName }}</h1>
				<p>今天是 {{ todayText }}，站点内容与运行状态一览。</p>
				<div class="hero-status">
					<span class="status-pill" :class="redisOk ? 'is-ok' : 'is-bad'">
						<i class="status-dot"></i>Redis {{ redisOk ? '正常' : '异常' }}
					</span>
					<span class="status-pill">MySQL {{ mysqlQps }} QPS</span>
					<span class="status-pill" :class="diskPercent > 85 ? 'is-bad' : ''">磁盘 {{ diskPercent }}%</span>
					<span class="status-pill">运行 {{ appUptime }}</span>
				</div>
			</div>
			<div class="dash-hero__actions">
				<el-button type="primary" icon="el-icon-edit-pen" @click="go('/website/news/index')">新闻管理</el-button>
				<el-button icon="el-icon-goods" @click="go('/website/product/index')">产品管理</el-button>
				<el-button icon="el-icon-chat-dot-round" @click="go('/website/message/index')">查看留言</el-button>
				<button type="button" class="refresh-btn" :class="{spinning: loading}" title="刷新数据" @click="load">
					<el-icon><el-icon-refresh /></el-icon>
				</button>
			</div>
		</section>

		<section class="stat-grid">
			<article v-for="item in stats" :key="item.key" class="stat-card">
				<div class="stat-card__top">
					<span class="stat-card__label">{{ item.label }}</span>
					<span class="stat-card__icon" :style="{background: item.bg, color: item.color}">
						<el-icon><component :is="item.icon" /></el-icon>
					</span>
				</div>
				<div class="stat-card__value" :class="{warn: item.warn}">{{ item.value }}</div>
				<div class="stat-card__foot">
					<span class="stat-card__sub">{{ item.sub }}</span>
				</div>
			</article>
		</section>

		<section class="chart-grid">
			<article class="panel panel--trend">
				<header class="panel__head">
					<div>
						<h3>近 14 天内容发布</h3>
						<p>新增新闻与访客留言的每日走势</p>
					</div>
					<div class="mini-kpis">
						<div class="mini-kpi"><span>14 天新闻</span><strong>{{ trendNewsTotal }}</strong></div>
						<div class="mini-kpi"><span>14 天留言</span><strong>{{ trendMessageTotal }}</strong></div>
					</div>
				</header>
				<scEcharts v-if="hasTrend" height="300px" :option="trendOption"></scEcharts>
				<el-empty v-else description="近 14 天暂无新增内容" :image-size="96"></el-empty>
			</article>

			<article class="panel panel--donut">
				<header class="panel__head">
					<div>
						<h3>内容构成</h3>
						<p>新闻、产品、下载与视频的占比</p>
					</div>
				</header>
				<scEcharts v-if="contentSum > 0" height="220px" :option="donutOption"></scEcharts>
				<el-empty v-else description="暂无内容数据" :image-size="80"></el-empty>
				<ul class="donut-legend">
					<li v-for="item in contentItems" :key="item.name">
						<span class="dot" :style="{background: item.color}"></span>
						<span class="name">{{ item.name }}</span>
						<strong>{{ item.value }}</strong>
						<span class="percent">{{ percent(item.value) }}%</span>
					</li>
				</ul>
			</article>
		</section>

		<section class="bottom-grid">
			<article class="panel panel--table">
				<header class="panel__head">
					<div>
						<h3>最新新闻</h3>
						<p>最近发布的内容动态</p>
					</div>
					<a class="panel__link" @click="go('/website/news/index')">查看全部 <el-icon><el-icon-arrow-right /></el-icon></a>
				</header>
				<el-table :data="newsList" class="dash-table" @row-click="go('/website/news/index')">
					<el-table-column label="标题" min-width="240">
						<template #default="{row}">
							<div class="news-title">{{ row.title || '未命名新闻' }}</div>
							<div class="news-sub">{{ (row.news_cate && row.news_cate.name) || '未分类' }}</div>
						</template>
					</el-table-column>
					<el-table-column label="状态" width="92" align="center">
						<template #default="{row}">
							<el-tag size="small" :type="row.is_show === 10 ? 'success' : 'info'">{{ row.is_show === 10 ? '已发布' : '隐藏' }}</el-tag>
						</template>
					</el-table-column>
					<el-table-column label="发布时间" width="150">
						<template #default="{row}">{{ shortTime(row.create_at) }}</template>
					</el-table-column>
					<template #empty>
						<el-empty description="暂无新闻" :image-size="80"></el-empty>
					</template>
				</el-table>
			</article>

			<article class="panel panel--message">
				<header class="panel__head">
					<div>
						<h3>最新留言</h3>
						<p>待处理的访客咨询</p>
					</div>
					<a class="panel__link" @click="go('/website/message/index')">查看全部 <el-icon><el-icon-arrow-right /></el-icon></a>
				</header>
				<ul class="msg-list">
					<li v-for="m in messages" :key="m.id" @click="go('/website/message/index')">
						<span class="msg-dot" :class="m.status === 10 ? 'is-pending' : 'is-done'"></span>
						<div class="msg-main">
							<div class="msg-top">
								<strong>{{ m.title || '未命名留言' }}</strong>
								<el-tag size="small" :type="m.status === 10 ? 'warning' : 'success'">{{ m.status === 10 ? '待处理' : '已处理' }}</el-tag>
							</div>
							<p>{{ m.real_name || m.mobile || m.email || '匿名访客' }} · {{ shortTime(m.create_at) }}</p>
						</div>
					</li>
					<li v-if="!messages.length" class="msg-empty">
						<el-empty description="暂无留言" :image-size="70"></el-empty>
					</li>
				</ul>
			</article>
		</section>

		<section class="quick-grid">
			<button v-for="q in quickLinks" :key="q.path" type="button" class="quick-item" @click="go(q.path)">
				<span class="quick-item__icon" :style="{background: q.bg, color: q.color}">
					<el-icon><component :is="q.icon" /></el-icon>
				</span>
				<span class="quick-item__text">
					<strong>{{ q.label }}</strong>
					<small>{{ q.desc }}</small>
				</span>
			</button>
		</section>
	</div>
</template>

<script>
import scEcharts from '@/components/scEcharts'

export default {
	name: 'dashboard',
	components: {
		scEcharts
	},
	data() {
		return {
			loading: false,
			data: {
				app: {}, mysql: {}, redis: {}, disk: {}, business: {}, slow: {}
			},
			newsList: [],
			messages: [],
			quickLinks: [
				{ label: '新闻管理', desc: '发布与分类', icon: 'el-icon-document', path: '/website/news/index', color: '#5b5bf6', bg: 'rgba(91,91,246,.12)' },
				{ label: '产品管理', desc: '产品与规格', icon: 'el-icon-goods', path: '/website/product/index', color: '#f97316', bg: 'rgba(249,115,22,.12)' },
				{ label: '下载中心', desc: '资料与附件', icon: 'el-icon-download', path: '/website/download/index', color: '#10b981', bg: 'rgba(16,185,129,.12)' },
				{ label: '视频管理', desc: '视频与分类', icon: 'el-icon-video-camera', path: '/website/video/index', color: '#8b5cf6', bg: 'rgba(139,92,246,.12)' },
				{ label: '留言反馈', desc: '客户咨询', icon: 'el-icon-chat-dot-round', path: '/website/message/index', color: '#ec4899', bg: 'rgba(236,72,153,.12)' },
				{ label: '系统监控', desc: '运行状态', icon: 'el-icon-monitor', path: '/system/monitor/index', color: '#0ea5e9', bg: 'rgba(14,165,233,.12)' }
			]
		}
	},
	computed: {
		userName() {
			const userInfo = this.$TOOL.data.get('USER_INFO') || {}
			return userInfo.userName || '管理员'
		},
		greeting() {
			const h = new Date().getHours()
			if (h < 6) return '凌晨好'
			if (h < 12) return '上午好'
			if (h < 14) return '中午好'
			if (h < 18) return '下午好'
			return '晚上好'
		},
		todayText() {
			const d = new Date()
			const week = '日一二三四五六'[d.getDay()]
			return `${d.getFullYear()}年${d.getMonth() + 1}月${d.getDate()}日 星期${week}`
		},
		business() {
			return this.data.business || {}
		},
		redisOk() {
			return !!(this.data.redis && this.data.redis.ok)
		},
		mysqlQps() {
			return (this.data.mysql && this.data.mysql.qps) || 0
		},
		diskPercent() {
			const percent = Number((this.data.disk && this.data.disk.used_percent) || 0)
			return percent.toFixed(0)
		},
		appUptime() {
			return (this.data.app && this.data.app.uptime_text) || '-'
		},
		stats() {
			const b = this.business
			const slow = this.data.slow || {}
			return [
				{
					key: 'news', label: '新闻总数', value: this.count(b.news_total),
					sub: `今日新增 ${this.count(b.news_today)} 篇`,
					icon: 'el-icon-document', color: '#5b5bf6', bg: 'rgba(91,91,246,.12)'
				},
				{
					key: 'product', label: '产品总数', value: this.count(b.product_total),
					sub: `下载 ${this.count(b.download_total)} · 视频 ${this.count(b.video_total)}`,
					icon: 'el-icon-goods', color: '#f97316', bg: 'rgba(249,115,22,.12)'
				},
				{
					key: 'message', label: '待处理留言', value: this.count(b.message_pending),
					sub: `今日 ${this.count(b.message_today)} 条 / 累计 ${this.count(b.message_total)} 条`,
					icon: 'el-icon-chat-dot-round', color: '#10b981', bg: 'rgba(16,185,129,.12)',
					warn: Number(b.message_pending || 0) > 0
				},
				{
					key: 'slow', label: '24 小时慢请求', value: this.count(slow.count_24h),
					sub: `阈值 ${slow.threshold_ms || 500}ms · 最高 ${slow.max_ms || 0}ms`,
					icon: 'el-icon-stopwatch', color: '#ef4444', bg: 'rgba(239,68,68,.12)',
					warn: Number(slow.count_24h || 0) > 0
				}
			]
		},
		trend() {
			return this.business.content_trend || []
		},
		trendNewsTotal() {
			return this.trend.reduce((sum, item) => sum + Number(item.news || 0), 0)
		},
		trendMessageTotal() {
			return this.trend.reduce((sum, item) => sum + Number(item.message || 0), 0)
		},
		hasTrend() {
			return this.trendNewsTotal > 0 || this.trendMessageTotal > 0
		},
		contentItems() {
			const b = this.business
			return [
				{ name: '新闻', value: Number(b.news_total || 0), color: '#5b5bf6' },
				{ name: '产品', value: Number(b.product_total || 0), color: '#f97316' },
				{ name: '下载', value: Number(b.download_total || 0), color: '#10b981' },
				{ name: '视频', value: Number(b.video_total || 0), color: '#8b5cf6' }
			]
		},
		contentSum() {
			return this.contentItems.reduce((sum, item) => sum + item.value, 0)
		},
		trendOption() {
			const axisLabel = { color: '#9aa0b4', fontSize: 11 }
			return {
				legend: {
					show: true, right: 0, top: 0, icon: 'circle', itemWidth: 8, itemHeight: 8,
					textStyle: { color: '#7d8296', fontSize: 12 }, data: ['新增新闻', '新增留言']
				},
				tooltip: {
					trigger: 'axis',
					backgroundColor: '#17162f', borderWidth: 0, padding: [10, 14],
					textStyle: { color: '#fff', fontSize: 12 },
					axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(148,163,184,.08)' } }
				},
				grid: { left: 6, right: 12, top: 42, bottom: 4, containLabel: true },
				xAxis: {
					type: 'category', data: this.trend.map(item => String(item.day).slice(5)),
					axisLine: { show: false }, axisTick: { show: false },
					axisLabel: { ...axisLabel, margin: 14 }
				},
				yAxis: {
					type: 'value', minInterval: 1,
					splitLine: { lineStyle: { color: 'rgba(148,163,184,.18)' } },
					axisLabel
				},
				series: [
					{
						name: '新增新闻', type: 'bar', barMaxWidth: 18,
						itemStyle: { color: '#5b5bf6', borderRadius: [6, 6, 0, 0] },
						data: this.trend.map(item => Number(item.news || 0))
					},
					{
						name: '新增留言', type: 'line', smooth: true, showSymbol: false, symbol: 'circle', symbolSize: 7,
						lineStyle: { width: 2.5, color: '#f97316' }, itemStyle: { color: '#f97316' },
						areaStyle: {
							color: {
								type: 'linear', x: 0, y: 0, x2: 0, y2: 1,
								colorStops: [{ offset: 0, color: 'rgba(249,115,22,.2)' }, { offset: 1, color: 'rgba(249,115,22,0)' }]
							}
						},
						data: this.trend.map(item => Number(item.message || 0))
					}
				]
			}
		},
		donutOption() {
			const dark = document.documentElement.classList.contains('dark')
			return {
				tooltip: {
					trigger: 'item',
					backgroundColor: '#17162f', borderWidth: 0, padding: [10, 14],
					textStyle: { color: '#fff', fontSize: 12 },
					formatter: (p) => `${p.marker} ${p.name}<br/>${this.count(p.value)} 条 · ${p.percent}%`
				},
				series: [{
					type: 'pie', radius: ['64%', '84%'], center: ['50%', '50%'], avoidLabelOverlap: false,
					itemStyle: { borderRadius: 8, borderColor: dark ? '#1c1d2e' : '#ffffff', borderWidth: 3 },
					label: { show: false }, labelLine: { show: false },
					emphasis: { scale: true, scaleSize: 4 },
					data: this.contentItems.map(item => ({ name: item.name, value: item.value, itemStyle: { color: item.color } }))
				}]
			}
		}
	},
	mounted() {
		this.load()
	},
	methods: {
		async load() {
			this.loading = true
			try {
				const results = await Promise.allSettled([
					this.$API.system.monitor.overview.post({}),
					this.$API.website.news.list.get({ page: 1, pageSize: 5 }),
					this.$API.website.message.list.get({ page: 1, pageSize: 5 })
				])
				const [overview, news, message] = results

				if (overview.status === 'fulfilled' && overview.value.code === 200 && overview.value.data) {
					this.data = overview.value.data
				}
				if (news.status === 'fulfilled' && news.value.code === 200 && news.value.data) {
					this.newsList = news.value.data.list || []
				}
				if (message.status === 'fulfilled' && message.value.code === 200 && message.value.data) {
					this.messages = message.value.data.list || []
				}
			} finally {
				this.loading = false
			}
		},
		percent(value) {
			if (!this.contentSum) return '0.0'
			return ((value / this.contentSum) * 100).toFixed(1)
		},
		count(value) {
			return Number(value || 0).toLocaleString('zh-CN')
		},
		shortTime(value) {
			return value ? String(value).slice(5, 16) : '—'
		},
		go(path) {
			this.$router.push({ path })
		}
	}
}
</script>

<style scoped>
.dash {padding: 18px 20px 28px;display: flex;flex-direction: column;gap: 16px;max-width: 1680px;margin: 0 auto;}

.dash-hero {position: relative;overflow: hidden;background: var(--app-card-bg);border: 1px solid var(--app-border);border-radius: 18px;padding: 22px 24px;display: flex;align-items: center;justify-content: space-between;gap: 20px;box-shadow: var(--app-shadow);}
.dash-hero::after {content: "";position: absolute;right: -70px;top: -90px;width: 280px;height: 280px;border-radius: 50%;background: radial-gradient(circle, rgba(99,102,241,.16), transparent 66%);pointer-events: none;}
.dash-hero::before {content: "";position: absolute;right: 140px;bottom: -110px;width: 200px;height: 200px;border-radius: 50%;background: radial-gradient(circle, rgba(249,115,22,.1), transparent 68%);pointer-events: none;}
.dash-hero__text {position: relative;z-index: 1;min-width: 0;}
.dash-hero__eyebrow {font-size: 10px;font-weight: 700;letter-spacing: .18em;color: var(--el-color-primary);margin-bottom: 8px;}
.dash-hero h1 {font-size: 22px;font-weight: 700;color: var(--el-text-color-primary);letter-spacing: -.01em;}
.dash-hero p {margin-top: 8px;font-size: 13px;color: var(--el-text-color-secondary);}
.hero-status {display: flex;flex-wrap: wrap;gap: 8px;margin-top: 14px;}
.status-pill {display: inline-flex;align-items: center;gap: 6px;height: 26px;padding: 0 10px;border-radius: 8px;background: var(--el-fill-color-light);font-size: 12px;color: var(--el-text-color-secondary);}
.status-dot {width: 6px;height: 6px;border-radius: 50%;background: #c0c4d0;}
.status-pill.is-ok .status-dot {background: #10b981;}
.status-pill.is-ok {color: #0f9d76;background: rgba(16,185,129,.1);}
.status-pill.is-bad .status-dot {background: #ef4444;}
.status-pill.is-bad {color: #e11d48;background: rgba(244,63,94,.1);}
.dash-hero__actions {position: relative;z-index: 1;display: flex;align-items: center;gap: 10px;flex-shrink: 0;}
.refresh-btn {width: 40px;height: 40px;border-radius: 12px;border: 1px solid var(--app-border);background: var(--app-card-bg);color: var(--el-text-color-secondary);display: flex;align-items: center;justify-content: center;cursor: pointer;transition: color .2s,border-color .2s;}
.refresh-btn:hover {color: var(--el-color-primary);border-color: var(--el-color-primary-light-7);}
.refresh-btn .el-icon {font-size: 17px;}
.refresh-btn.spinning .el-icon {animation: dash-spin .9s linear infinite;}
@keyframes dash-spin {to {transform: rotate(360deg);}}

.stat-grid {display: grid;grid-template-columns: repeat(4, minmax(0, 1fr));gap: 16px;}
.stat-card {background: var(--app-card-bg);border: 1px solid var(--app-border);border-radius: 16px;padding: 18px 20px;box-shadow: var(--app-shadow);transition: transform .2s, box-shadow .2s;}
.stat-card:hover {transform: translateY(-2px);box-shadow: 0 18px 36px -26px rgba(17,24,39,.5);}
.stat-card__top {display: flex;align-items: center;justify-content: space-between;gap: 10px;}
.stat-card__label {font-size: 13px;font-weight: 500;color: var(--el-text-color-secondary);}
.stat-card__icon {width: 38px;height: 38px;border-radius: 12px;display: flex;align-items: center;justify-content: center;font-size: 19px;}
.stat-card__value {margin-top: 14px;font-size: 27px;font-weight: 700;letter-spacing: -.01em;color: var(--el-text-color-primary);font-variant-numeric: tabular-nums;white-space: nowrap;overflow: hidden;text-overflow: ellipsis;}
.stat-card__value.warn {color: #e11d48;}
.stat-card__foot {display: flex;align-items: center;gap: 8px;margin-top: 12px;font-size: 12px;color: var(--el-text-color-secondary);min-width: 0;}
.stat-card__sub {overflow: hidden;text-overflow: ellipsis;white-space: nowrap;}

.chart-grid {display: grid;grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);gap: 16px;}
.panel {background: var(--app-card-bg);border: 1px solid var(--app-border);border-radius: 16px;padding: 18px 20px;box-shadow: var(--app-shadow);min-width: 0;}
.panel__head {display: flex;align-items: flex-start;justify-content: space-between;gap: 16px;margin-bottom: 8px;}
.panel__head h3 {font-size: 15px;font-weight: 600;color: var(--el-text-color-primary);}
.panel__head p {margin-top: 4px;font-size: 12px;color: var(--el-text-color-secondary);}
.mini-kpis {display: flex;gap: 24px;flex-shrink: 0;}
.mini-kpi {display: flex;flex-direction: column;align-items: flex-end;gap: 3px;}
.mini-kpi span {font-size: 11px;color: var(--el-text-color-secondary);}
.mini-kpi strong {font-size: 16px;font-weight: 700;color: var(--el-text-color-primary);font-variant-numeric: tabular-nums;}
.panel--donut {display: flex;flex-direction: column;}
.donut-legend {margin-top: 8px;display: flex;flex-direction: column;gap: 12px;}
.donut-legend li {display: flex;align-items: center;gap: 8px;font-size: 13px;color: var(--el-text-color-regular);}
.donut-legend .dot {width: 8px;height: 8px;border-radius: 50%;flex-shrink: 0;}
.donut-legend .name {flex: 1;}
.donut-legend strong {font-weight: 600;font-variant-numeric: tabular-nums;}
.donut-legend .percent {width: 52px;text-align: right;font-size: 12px;color: var(--el-text-color-secondary);}

.bottom-grid {display: grid;grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);gap: 16px;}
.panel--table {padding-bottom: 8px;}
.panel__link {display: inline-flex;align-items: center;gap: 4px;font-size: 12px;font-weight: 500;color: var(--el-color-primary);cursor: pointer;flex-shrink: 0;}
.panel__link .el-icon {font-size: 13px;}
.dash-table {--el-table-header-bg-color: transparent;--el-table-border-color: var(--app-border);}
.dash-table :deep(.el-table__row) {cursor: pointer;}
.dash-table :deep(th.el-table__cell) {background: transparent;font-size: 11px;letter-spacing: .04em;}
.dash-table :deep(td.el-table__cell) {border-bottom: 1px solid var(--app-border);padding: 11px 0;}
.dash-table :deep(.el-table__cell .cell) {padding-left: 4px;padding-right: 4px;}
.news-title {font-weight: 500;color: var(--el-text-color-primary);overflow: hidden;text-overflow: ellipsis;white-space: nowrap;}
.news-sub {margin-top: 3px;font-size: 12px;color: var(--el-text-color-secondary);overflow: hidden;text-overflow: ellipsis;white-space: nowrap;}

.msg-list {display: flex;flex-direction: column;}
.msg-list li {display: flex;gap: 10px;padding: 11px 8px;border-radius: 10px;cursor: pointer;transition: background .2s;}
.msg-list li + li {border-top: 1px dashed var(--app-border);}
.msg-list li:hover {background: var(--el-fill-color-light);}
.msg-dot {width: 7px;height: 7px;border-radius: 50%;margin-top: 7px;flex-shrink: 0;background: #10b981;}
.msg-dot.is-pending {background: #f59e0b;}
.msg-main {min-width: 0;flex: 1;}
.msg-top {display: flex;align-items: center;justify-content: space-between;gap: 10px;}
.msg-top strong {font-size: 13px;font-weight: 500;color: var(--el-text-color-primary);overflow: hidden;text-overflow: ellipsis;white-space: nowrap;}
.msg-main p {margin-top: 4px;font-size: 12px;color: var(--el-text-color-secondary);overflow: hidden;text-overflow: ellipsis;white-space: nowrap;}
.msg-empty {justify-content: center;border-top: 0;}

.quick-grid {display: grid;grid-template-columns: repeat(6, minmax(0, 1fr));gap: 12px;}
.quick-item {display: flex;align-items: center;gap: 12px;padding: 13px 14px;border-radius: 14px;border: 1px solid var(--app-border);background: var(--app-card-bg);cursor: pointer;text-align: left;font-family: inherit;box-shadow: var(--app-shadow);transition: background .2s,border-color .2s,transform .2s;}
.quick-item:hover {background: var(--el-fill-color-light);border-color: var(--el-color-primary-light-7);transform: translateY(-1px);}
.quick-item__icon {width: 38px;height: 38px;border-radius: 12px;display: flex;align-items: center;justify-content: center;font-size: 18px;flex-shrink: 0;}
.quick-item__text {display: flex;flex-direction: column;gap: 2px;min-width: 0;}
.quick-item__text strong {font-size: 13px;font-weight: 600;color: var(--el-text-color-primary);}
.quick-item__text small {font-size: 11px;color: var(--el-text-color-secondary);white-space: nowrap;overflow: hidden;text-overflow: ellipsis;}

@media (max-width: 1400px) {
	.stat-grid {grid-template-columns: repeat(2, minmax(0, 1fr));}
	.quick-grid {grid-template-columns: repeat(3, minmax(0, 1fr));}
}
@media (max-width: 1200px) {
	.chart-grid, .bottom-grid {grid-template-columns: minmax(0, 1fr);}
	.dash-hero {flex-direction: column;align-items: flex-start;}
}
@media (max-width: 768px) {
	.dash {padding: 14px 12px 22px;gap: 12px;}
	.dash-hero {padding: 18px;}
	.dash-hero h1 {font-size: 19px;}
	.dash-hero__actions {width: 100%;flex-wrap: wrap;}
	.stat-grid {grid-template-columns: minmax(0, 1fr);}
	.mini-kpis {display: none;}
	.quick-grid {grid-template-columns: repeat(2, minmax(0, 1fr));}
}
</style>
