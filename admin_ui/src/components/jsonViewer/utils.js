export function tryParseJson(value) {
	let v = value;
	for (let i = 0; i < 3; i++) {
		if (typeof v !== 'string') break;
		const s = v.trim();
		if (!s || (s[0] !== '{' && s[0] !== '[')) break;
		try {
			v = JSON.parse(s);
		} catch {
			break;
		}
	}
	return v;
}

export function isPlainObject(v) {
	return v !== null && typeof v === 'object' && !Array.isArray(v);
}

export function isContainer(v) {
	return Array.isArray(v) || isPlainObject(v);
}

export function stringifyForCopy(value) {
	const parsed = tryParseJson(value);
	if (typeof parsed === 'string') return parsed;
	try {
		return JSON.stringify(parsed, null, 2);
	} catch {
		return String(value);
	}
}

export function byteSize(value) {
	try {
		const s = typeof value === 'string' ? value : JSON.stringify(value);
		return s ? s.length : 0;
	} catch {
		return 0;
	}
}

export function formatSize(len) {
	if (!len) return '0 B';
	if (len < 1024) return len + ' B';
	if (len < 1024 * 1024) return (len / 1024).toFixed(1) + ' KB';
	return (len / 1024 / 1024).toFixed(2) + ' MB';
}

export function copyText(text) {
	const value = text == null ? '' : String(text);

	const legacyCopy = () => new Promise((resolve, reject) => {
		const ta = document.createElement('textarea');
		ta.value = value;
		ta.setAttribute('readonly', '');
		ta.style.cssText = 'position:fixed;top:-1000px;opacity:0;';
		document.body.appendChild(ta);
		ta.select();
		let ok;
		try {
			ok = document.execCommand('copy');
		} catch {
			ok = false;
		}
		document.body.removeChild(ta);
		ok ? resolve() : reject(new Error('复制失败'));
	});

	if (navigator.clipboard && window.isSecureContext) {
		return navigator.clipboard.writeText(value).catch(legacyCopy);
	}
	return legacyCopy();
}
