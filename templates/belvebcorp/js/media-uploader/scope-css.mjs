import fs from 'fs';

const file = new URL('./uploader.css', import.meta.url);
const css = strip(fs.readFileSync(file, 'utf8'), '@layer properties{');
const marker = '@layer utilities{';
const start = css.indexOf(marker);
if (start < 0) {
    process.exit(0);
}

let depth = 1;
let end = start + marker.length;
while (end < css.length && depth > 0) {
    if (css[end] === '{') {
        depth++;
    } else if (css[end] === '}') {
        depth--;
    }
    end++;
}
const body = css.slice(start + marker.length, end - 1);
const scoped = scope(body);
fs.writeFileSync(file, css.slice(0, start + marker.length) + scoped + css.slice(end - 1));

function scope(body) {
    let result = '';
    let buffer = '';
    let depth = 0;
    for (let i = 0; i < body.length; i++) {
        const char = body[i];
        if (char === '{') {
            if (depth === 0) {
                const selector = buffer.trim();
                buffer = '';
                if (selector.startsWith('@')) {
                    const inner = readBlock(body, i + 1);
                    result += selector + '{' + scope(inner.block) + '}';
                    i = inner.end;
                    continue;
                }
                result += splitSelectors(selector).map(function (part) {
                    return '.belveb-uploader ' + part.trim();
                }).join(',') + '{';
            } else {
                buffer += char;
            }
            depth++;
            continue;
        }
        if (char === '}') {
            depth--;
            buffer += char;
            if (depth === 0) {
                result += buffer;
                buffer = '';
            }
            continue;
        }
        buffer += char;
    }

    return result + buffer;
}

function splitSelectors(selector) {
    const parts = [];
    let current = '';
    let depth = 0;
    for (let i = 0; i < selector.length; i++) {
        const char = selector[i];
        if (char === '[') {
            depth++;
        } else if (char === ']') {
            depth = Math.max(0, depth - 1);
        }
        if (char === ',' && depth === 0) {
            parts.push(current);
            current = '';
            continue;
        }
        current += char;
    }
    if (current.trim() !== '') {
        parts.push(current);
    }

    return parts;
}

function strip(css, marker) {
    const start = css.indexOf(marker);
    if (start < 0) {
        return css;
    }
    let depth = 1;
    let end = start + marker.length;
    while (end < css.length && depth > 0) {
        if (css[end] === '{') {
            depth++;
        } else if (css[end] === '}') {
            depth--;
        }
        end++;
    }

    return css.slice(0, start) + css.slice(end);
}

function readBlock(body, from) {
    let depth = 1;
    let i = from;
    while (i < body.length && depth > 0) {
        if (body[i] === '{') {
            depth++;
        } else if (body[i] === '}') {
            depth--;
        }
        if (depth === 0) {
            break;
        }
        i++;
    }

    return { block: body.slice(from, i), end: i };
}
