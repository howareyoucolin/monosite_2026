/* Character forms and JSON share the schema supplied by WordPress. */
(function () {
	'use strict';
	function normalize(input, schema, path = 'profile') {
		if (!input || typeof input !== 'object' || Array.isArray(input)) throw new Error(`${path} must be a JSON object.`);
		if (path === 'profile' && schema.power && input.power && typeof input.power === 'object' && !Array.isArray(input.power)) {
			const ratings = ['overall_rank', 'strength', 'agility', 'wisdom', 'skills'];
			if (Object.keys(input.power).some(key => !ratings.includes(key))) throw new Error('power must be an array of named states, or the legacy rating object.');
			input = { ...input, power: [{ name: 'Base State', ...input.power }] };
		}
		for (const key of Object.keys(input)) {
			// Accept older imports while retiring the duplicate relationship summary.
			if (path === 'profile.profile' && key === 'related_to') continue;
			if (!Object.prototype.hasOwnProperty.call(schema, key)) throw new Error(`Unknown field: ${path}.${key}`);
		}
		const output = {};
		for (const [key, field] of Object.entries(schema)) {
			const list = ['repeater', 'lines', 'gallery'].includes(field.type);
			let value = Object.prototype.hasOwnProperty.call(input, key) ? input[key] : (field.default ?? (field.type === 'object' ? {} : (list ? [] : '')));
			const label = `${path}.${key}`;
			if (field.type === 'select') {
				if (typeof value !== 'string' || !field.options.includes(value)) throw new Error(`${label} must be one of: ${field.options.join(', ')}.`);
			} else if (field.type === 'object') value = normalize(value, field.fields, label);
			else if (list) {
				if (!Array.isArray(value) || value.length > 100 || value.length < (field.min_items || 0)) throw new Error(`${label} must be an array with ${field.min_items || 0} to 100 entries.`);
				value = value.map((item, index) => field.type === 'repeater' ? normalize(item, field.fields, `${label}[${index}]`) : scalar(item, field.type === 'gallery' ? 'url' : 'text', label));
				if (path === 'profile' && key === 'power') {
					const names = value.map(state => state.name.trim().toLowerCase());
					if (names.some(name => !name) || new Set(names).size !== names.length) throw new Error('Each power state needs a nonempty, unique name.');
				}
			} else {
				value = scalar(value, field.type, label);
				if (field.unit) {
					const match = value.match(field.unit === 'cm' ? /^([0-9]+(?:\.[0-9]+)?)\s*cm$/i : /^([0-9]+(?:\.[0-9]+)?)\s*lbs?$/i);
					if (match) value = match[1];
				}
			}
			output[key] = value;
		}
		return output;
	}
	function scalar(value, type, path) {
		if (typeof value !== 'string' && !(typeof value === 'number' && Number.isFinite(value))) throw new Error(`${path} must be text or a number. Use ? for unknown values.`);
		value = String(value).trim();
		if (['url', 'image'].includes(type) && value && value !== '?') {
			let url;
			try { url = new URL(value); } catch (_) { throw new Error(`${path} must be a full http:// or https:// URL, or ?.`); }
			if (!['http:', 'https:'].includes(url.protocol) || !url.hostname || url.username || url.password) throw new Error(`${path} must be a full http:// or https:// URL, or ?.`);
		}
		return value;
	}
	if (typeof module !== 'undefined' && module.exports) { module.exports = { normalize }; return; }
	document.addEventListener('DOMContentLoaded', function () {
		const root = document.getElementById('akw-character-editor');
		if (!root) return;
		const schema = window.akwCharacterSchema;
		const storage = document.getElementById('akw-character-document');
		const fields = document.getElementById('akw-character-fields');
		const transfer = document.getElementById('akw-character-transfer-json');
		const status = document.getElementById('akw-character-message');
		const title = document.getElementById('title');
		let data;
		try { data = normalize(JSON.parse(storage.value), schema); } catch (_) { return; }
		function element(tag, className, text) {
			const node = document.createElement(tag);
			if (className) node.className = className;
			if (text !== undefined) node.textContent = text;
			return node;
		}
		function button(label, action) {
			const node = element('button', 'button', label);
			node.type = 'button'; node.addEventListener('click', action); return node;
		}
		function sync() {
			data.name = title.value;
			storage.value = JSON.stringify(data);
			storage.dispatchEvent(new Event('change', { bubbles: true }));
		}
		function message(text, error = false) {
			status.textContent = text; status.classList.toggle('akw-character-error', error);
		}
		function renderField(key, field, owner, path) {
			const wrapper = element('div', 'akw-character-field');
			const id = `akw-field-${path}-${key}`;
			const label = element('label', '', field.label); label.htmlFor = id; wrapper.append(label);
			const multiline = ['textarea', 'lines', 'gallery'].includes(field.type);
			const select = field.type === 'select';
			const control = element(select ? 'select' : (multiline ? 'textarea' : 'input'), 'widefat');
			control.id = id;
			if (field.inputmode) control.setAttribute('inputmode', field.inputmode);
			if (select) {
				field.options.forEach(value => { const option = element('option', '', value); option.value = value; control.append(option); });
			} else if (!multiline) control.type = 'text';
			else control.rows = field.type === 'textarea' ? 4 : 3;
			const list = ['lines', 'gallery'].includes(field.type);
			control.value = list ? owner[key].join('\n') : owner[key];
			control.placeholder = '?';
			control.addEventListener(select ? 'change' : 'input', () => {
				owner[key] = list ? control.value.split('\n').map(value => value.trim()).filter(Boolean) : control.value;
				sync();
			});
			wrapper.append(control);
			if (field.unit) wrapper.append(element('span', 'description', 'Enter the number only.'));
			if (list) {
				const hint = element('span', 'description', field.type === 'gallery' ? 'One image URL per line.' : 'One entry per line.');
				hint.id = `${id}-hint`; control.setAttribute('aria-describedby', hint.id); wrapper.append(hint);
			}
			if (['image', 'gallery'].includes(field.type) && window.wp && window.wp.media) {
				const preview = element('div', 'akw-character-media-preview');
				function refreshPreview() {
					preview.replaceChildren();
					const urls = field.type === 'gallery' ? owner[key] : [owner[key]];
					urls.forEach(url => {
						if (!/^https?:\/\//i.test(url)) return;
						const image = element('img'); image.src = url; image.alt = ''; preview.append(image);
					});
				}
				control.addEventListener('input', refreshPreview);
				wrapper.append(button(field.type === 'gallery' ? 'Choose gallery images' : 'Choose portrait', () => {
					const frame = window.wp.media({ title: field.label, library: { type: 'image' }, multiple: field.type === 'gallery' });
					frame.on('select', () => {
						const urls = frame.state().get('selection').toJSON().map(item => item.url);
						owner[key] = field.type === 'gallery' ? urls : (urls[0] || '');
						control.value = field.type === 'gallery' ? urls.join('\n') : owner[key];
						refreshPreview(); sync();
					});
					frame.open();
				}));
				wrapper.append(button('Clear images', () => { owner[key] = list ? [] : ''; control.value = ''; refreshPreview(); sync(); }));
				wrapper.append(preview); refreshPreview();
			}
			return wrapper;
		}
		function render() {
			fields.replaceChildren();
			for (const [key, field] of Object.entries(schema)) {
				if (key === 'name') continue;
				if (!['object', 'repeater'].includes(field.type)) { fields.append(renderField(key, field, data, 'root')); continue; }
				const section = element('details', 'akw-character-section');
				section.dataset.characterSection = key;
				section.open = ['profile', 'power'].includes(key);
				section.append(element('summary', '', field.label));
				const body = element('div', field.type === 'object' ? 'akw-character-grid' : 'akw-character-repeater');
				if (field.type === 'object') {
					for (const [subkey, subfield] of Object.entries(field.fields)) body.append(renderField(subkey, subfield, data[key], key));
				} else {
					function renderRows(focusIndex) {
						body.replaceChildren();
						if (!data[key].length) body.append(element('p', 'description', 'No entries yet.'));
						data[key].forEach((entry, index) => {
							const row = element('fieldset', 'akw-character-row');
							row.append(element('legend', '', `${field.entry_label || field.label} ${index + 1}`));
							for (const [subkey, subfield] of Object.entries(field.fields)) row.append(renderField(subkey, subfield, entry, `${key}-${index}`));
							const actions = element('div', 'akw-character-actions');
							const up = button('Move up', () => { [data[key][index - 1], data[key][index]] = [data[key][index], data[key][index - 1]]; renderRows(index - 1); sync(); }); up.disabled = index === 0;
							const down = button('Move down', () => { [data[key][index + 1], data[key][index]] = [data[key][index], data[key][index + 1]]; renderRows(index + 1); sync(); }); down.disabled = index === data[key].length - 1;
							const remove = button(field.remove_label || 'Remove entry', () => { data[key].splice(index, 1); renderRows(Math.min(index, data[key].length - 1)); sync(); });
							remove.disabled = data[key].length <= (field.min_items || 0);
							actions.append(up, down, remove);
							row.append(actions); body.append(row);
						});
						const add = button(field.add_label || `Add ${field.label.toLowerCase()} entry`, () => {
							const entry = normalize({}, field.fields);
							if (key === 'power') {
								let number = data[key].length + 1;
								while (data[key].some(state => state.name.toLowerCase() === `state ${number}`)) number++;
								entry.name = `State ${number}`;
							}
							data[key].push(entry); renderRows(data[key].length - 1); sync();
						});
						add.disabled = data[key].length >= 100; body.append(add);
						if (focusIndex !== undefined) {
							const rows = body.querySelectorAll('fieldset');
							const target = rows[focusIndex]?.querySelector('input, textarea') || add; target.focus();
						}
					}
					renderRows();
				}
				section.append(body); fields.append(section);
			}
		}
		render();
		storage.hidden = true;
		document.getElementById('akw-character-json-label').hidden = true;
		document.getElementById('akw-character-transfer').hidden = false;
		title.addEventListener('input', sync);
		const legacyEditor = document.getElementById('postdivrich');
		if (legacyEditor) {
			const details = element('details', 'akw-character-legacy');
			details.append(element('summary', '', 'Previous page content (preserved)'));
			legacyEditor.before(details); details.append(legacyEditor);
			const toggle = root.querySelector('[name="akw_character_structured"]');
			details.open = !toggle.checked;
			toggle.addEventListener('change', () => { details.open = !toggle.checked; });
		}
		root.querySelectorAll('[data-character-action]').forEach(control => control.addEventListener('click', async () => {
			try {
				const action = control.dataset.characterAction;
				if (action === 'import') {
					if (transfer.value.length > 500000) throw new Error('Profile JSON must be smaller than 500 KB.');
					const imported = normalize(JSON.parse(transfer.value), schema);
					data = imported;
					if (data.name) { title.value = data.name; title.dispatchEvent(new Event('input', { bubbles: true })); }
					render(); sync();
					message('Imported into the form. Review the fields, enable the structured layout, then click Update or Publish.');
				} else {
					sync();
					const json = JSON.stringify(normalize(data, schema), null, 2);
					transfer.value = json;
					if (action === 'copy') {
						try { await navigator.clipboard.writeText(json); message('JSON copied.'); }
						catch (_) { transfer.focus(); transfer.select(); message('Select and copy the JSON below with Ctrl+C or Command+C.'); }
					} else if (action === 'download') {
						const url = URL.createObjectURL(new Blob([json], { type: 'application/json' }));
						const link = element('a'); link.href = url; link.download = `${data.name.replace(/[^a-z0-9]+/gi, '-').toLowerCase() || 'character'}.json`;
						document.body.append(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
						message('JSON downloaded.');
					} else message('Exported current form values below.');
				}
			} catch (error) { message(`Import/export failed: ${error.message} Your form values are unchanged.`, true); }
		}));
	});
})();
