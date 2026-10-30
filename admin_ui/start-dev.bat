@echo off
REM ---------------------------------------------------------------------------
REM scui 前端开发服务器启动脚本
REM   - 端口由 .env.development 的 VUE_APP_PORT 决定（默认 9000）
REM   - 接口地址 VUE_APP_API_BASEURL 指向 webman 容器映射的宿主机端口 8787
REM   - VUE_APP_PROXY=true 时由 vite 把 /api 转发到后端，规避浏览器跨域预检
REM 关闭服务：直接关闭本窗口，或在此窗口按 Ctrl+C
REM ---------------------------------------------------------------------------
cd /d "%~dp0"
title scui dev (9000)
echo [scui] starting vite dev server ...
pnpm dev
echo.
echo [scui] dev server exited. Press any key to close.
pause >nul
