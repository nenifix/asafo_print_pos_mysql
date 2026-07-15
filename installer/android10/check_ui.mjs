import fs from 'node:fs';

const file = new URL('./AsafoPrintPOSAndroid10/app/src/main/assets/index.html', import.meta.url);
const html = fs.readFileSync(file, 'utf8');
const script = html.match(/<script>([\s\S]*?)<\/script>/)?.[1];
if (!script) throw new Error('Embedded Android UI script is missing.');
new Function(script);
for (const expected of [
  'class="sticky-submit"',
  'id="topGrand"',
  'id="largeWidth"',
  'min="0"',
  'value="0"',
  '<option value="ft" selected>Feet</option>',
]) {
  if (!html.includes(expected)) throw new Error(`Android UI is missing: ${expected}`);
}
console.log('Android UI checks passed.');
