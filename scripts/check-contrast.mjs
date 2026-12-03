// Verifies WCAG 2.2 AA contrast for the theme's token pairs in light and dark.
// Run: npm run check:contrast
import { readFileSync } from 'node:fs';

const css = readFileSync(
    new URL('../resources/css/app.css', import.meta.url),
    'utf8',
);

function block(selector) {
    const start = css.indexOf(`\n${selector} {`);
    if (start === -1) throw new Error(`Block ${selector} not found`);
    const end = css.indexOf('\n}', start);
    const tokens = {};
    for (const m of css
        .slice(start, end)
        .matchAll(/--([\w-]+):\s*oklch\(([^)]+)\)/g)) {
        tokens[m[1]] = m[2].trim().split(/\s+/).map(Number);
    }
    return tokens;
}

function oklchToLinearRgb([L, C, H]) {
    const h = (H * Math.PI) / 180;
    const a = C * Math.cos(h);
    const b = C * Math.sin(h);
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    return [
        4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
        -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
        -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
    ].map((v) => Math.min(1, Math.max(0, v)));
}

function luminance(color) {
    const [r, g, b] = oklchToLinearRgb(color);
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function ratio(a, b) {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
}

// [foreground token, background token, minimum ratio]
const TEXT = 4.5; // body text
const UI = 3; // large text, icons, control boundaries, focus indicator
const pairs = [
    ['foreground', 'background', TEXT],
    ['foreground', 'card', TEXT],
    ['card-foreground', 'card', TEXT],
    ['popover-foreground', 'popover', TEXT],
    ['muted-foreground', 'background', TEXT],
    ['muted-foreground', 'card', TEXT],
    ['muted-foreground', 'muted', TEXT],
    ['secondary-foreground', 'secondary', TEXT],
    ['accent-foreground', 'accent', TEXT],
    ['primary-foreground', 'primary', TEXT],
    ['accent-strong', 'card', TEXT],
    ['accent-strong', 'background', TEXT],
    ['destructive-foreground', 'card', TEXT],
    ['destructive-foreground', 'background', TEXT],
    ['success', 'success-soft', TEXT],
    ['success', 'card', TEXT],
    ['warning', 'warning-soft', TEXT],
    ['warning', 'card', TEXT],
    ['danger', 'danger-soft', TEXT],
    ['danger', 'card', TEXT],
    ['info', 'info-soft', TEXT],
    ['info', 'card', TEXT],
    ['sidebar-foreground', 'sidebar', TEXT],
    ['sidebar-accent-foreground', 'sidebar-accent', TEXT],
    ['sidebar-primary-foreground', 'sidebar-primary', TEXT],
    ['muted-foreground', 'popover', TEXT],
    ['danger', 'background', TEXT],
    ['background', 'foreground', TEXT],
    ['card', 'accent-strong', UI],
    ['input', 'card', UI],
    ['input', 'background', UI],
    ['ring', 'card', UI],
    ['focus-indicator', 'background', UI],
    ['focus-indicator', 'card', UI],
];

let failures = 0;
for (const [name, selector] of [
    ['light', ':root'],
    ['dark', '.dark'],
]) {
    const tokens = block(selector);
    for (const [fg, bg, min] of pairs) {
        if (!tokens[fg] || !tokens[bg]) {
            console.error(
                `FAIL ${name}: missing token --${!tokens[fg] ? fg : bg}`,
            );
            failures++;
            continue;
        }
        const r = ratio(tokens[fg], tokens[bg]);
        if (r < min) {
            console.error(
                `FAIL ${name}: --${fg} on --${bg} = ${r.toFixed(2)} (needs ${min})`,
            );
            failures++;
        }
    }
}

if (failures > 0) {
    console.error(`\n${failures} contrast failure(s).`);
    process.exit(1);
}
console.log(`pass: ${pairs.length * 2} token pairs meet WCAG 2.2 AA contrast.`);
