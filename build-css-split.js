// Splits the compiled Tailwind bundle into two files:
//   assets/css/tailwind.css         — core (render-blocking, cached)
//   assets/css/tailwind-content.css — .entry-content + typography
//                                     (singular views only, deferred)
// Reads assets/css/tailwind-full.css (unminified build output),
// minifies both halves with lightningcss, deletes the full file.
const fs = require('fs');
const postcss = require('postcss');
const { transform } = require('lightningcss');

const FULL = 'assets/css/tailwind-full.css';
const CORE_OUT = 'assets/css/tailwind.css';
const CONTENT_OUT = 'assets/css/tailwind-content.css';

function isContentSelector(sel) {
	return /\.entry-content\b/.test(sel) || sel.includes('prose');
}
function atruleKey(node) {
	return node.type + ':' + node.name + ':' + (node.params || '');
}
function ensurePath(contentRoot, ancestors) {
	let box = contentRoot;
	for (const anc of ancestors) {
		const key = atruleKey(anc);
		let found = null;
		box.each(child => {
			if (!found && child.type === 'atrule' && atruleKey(child) === key) found = child;
		});
		if (!found) {
			found = anc.clone();
			found.removeAll();
			box.append(found);
		}
		box = found;
	}
	return box;
}
async function minify(css, file) {
	const { code } = await transform({ code: Buffer.from(css, 'utf8'), minify: true });
	fs.writeFileSync(file, code);
	console.log(file, code.length, 'bytes');
}

(async () => {
	const root = postcss.parse(fs.readFileSync(FULL, 'utf8'));
	const contentRoot = postcss.root();

	const rules = [];
	root.walkRules(r => rules.push(r));

	for (const rule of rules) {
		if (rule.parent && rule.parent.type === 'atrule' && /keyframes/i.test(rule.parent.name)) {
			continue;
		}
		const selectors = rule.selectors;
		const contentSel = selectors.filter(isContentSelector);
		if (!contentSel.length) {
			continue;
		}
		const ancestors = [];
		let p = rule.parent;
		while (p && p.type !== 'root') {
			ancestors.unshift(p);
			p = p.parent;
		}
		const targetBox = ensurePath(contentRoot, ancestors);
		if (contentSel.length === selectors.length) {
			targetBox.append(rule.clone());
			rule.remove();
		} else {
			const clone = rule.clone();
			clone.selector = contentSel.join(',');
			targetBox.append(clone);
			rule.selector = selectors.filter(s => !isContentSelector(s)).join(',');
		}
	}

	await minify(root.toString(), CORE_OUT);
	await minify(contentRoot.toString(), CONTENT_OUT);
	fs.unlinkSync(FULL);
	console.log('split done');
})().catch(e => {
	console.error(e);
	process.exit(1);
});
