/* eslint-env jest */
/**
 * @since 3.9.3
 */

/**
 * External dependencies
 */
import fs from 'fs';
import path from 'path';
import { parse } from '@babel/parser';

/*
 * `edit.js` is over 3,000 lines with dozens of editor imports, so it cannot be mounted here the way
 * `link-color-controls.test.js` mounts its component. This reads the file as a syntax tree instead, which
 * pins the one thing that test cannot see: that the Link Settings panel renders `LinkColorControls` with
 * the same Style Library groups as the Color and Background Color fields. It is a structural check, not a
 * render, so it says nothing about what the control does once mounted.
 */
const source = fs.readFileSync(path.join(__dirname, '..', 'edit.js'), 'utf8');
const ast = parse(source, { sourceType: 'module', plugins: ['jsx'] });

/**
 * Collect every syntax node, at any depth, that the predicate accepts.
 *
 * @param {Object}   node      The node to search from.
 * @param {Function} predicate Receives a node and returns whether to keep it.
 *
 * @since 3.9.3
 *
 * @return {Array<Object>} The matching nodes, in source order.
 */
function findAll(node, predicate) {
	const found = [];

	const visit = (value) => {
		if (Array.isArray(value)) {
			value.forEach(visit);

			return;
		}

		if (!value || typeof value !== 'object') {
			return;
		}

		if (typeof value.type === 'string' && predicate(value)) {
			found.push(value);
		}

		Object.keys(value).forEach((key) => {
			if (key !== 'loc') {
				visit(value[key]);
			}
		});
	};

	visit(node);

	return found;
}

/**
 * The JSX elements with the given tag name.
 *
 * @param {string} name The component name.
 *
 * @since 3.9.3
 *
 * @return {Array<Object>} The matching JSX elements.
 */
function elementsNamed(name) {
	return findAll(ast, (node) => node.type === 'JSXElement' && node.openingElement.name.name === name);
}

/**
 * The identifier a JSX attribute is bound to, or null when it is not a plain `{identifier}`.
 *
 * @param {Object} element The JSX element.
 * @param {string} name    The attribute name.
 *
 * @since 3.9.3
 *
 * @return {?string} The identifier name.
 */
function identifierProp(element, name) {
	const attribute = element.openingElement.attributes.find((item) => item.name?.name === name);
	const expression = attribute?.value?.expression;

	return expression?.type === 'Identifier' ? expression.name : null;
}

describe('Text (Adv) edit.js link color wiring', () => {
	/**
	 * Link Color and Hover Color come from one `LinkColorControls`, not from a second picker.
	 *
	 * @return {void}
	 */
	it('renders the link color pair through LinkColorControls once', () => {
		expect(elementsNamed('LinkColorControls')).toHaveLength(1);
	});

	/**
	 * The component is handed the block's own link attributes and its setter, so a pick lands in
	 * `linkColor` / `linkHoverColor` and not in some other attribute.
	 *
	 * @return {void}
	 */
	it('passes LinkColorControls the link attributes and the block attribute setter', () => {
		const [element] = elementsNamed('LinkColorControls');

		expect(identifierProp(element, 'linkColor')).toBe('linkColor');
		expect(identifierProp(element, 'linkHoverColor')).toBe('linkHoverColor');
		expect(identifierProp(element, 'setAttributes')).toBe('setAttributes');
	});

	/**
	 * The bug: the link fields did not list the Style Library colors the Color field lists. They do
	 * once they are given the very same groups value the Color and Background Color fields use.
	 *
	 * @return {void}
	 */
	it('gives LinkColorControls the same groups the Color and Background Color fields use', () => {
		const [element] = elementsNamed('LinkColorControls');
		const fieldGroups = new Set(elementsNamed('ColorControl').map((control) => identifierProp(control, 'groups')));

		expect(fieldGroups).toEqual(new Set(['colorGroups']));
		expect(identifierProp(element, 'colorGroups')).toBe('colorGroups');
	});

	/**
	 * Those shared groups are the block's Style Library groups, fetched once per render.
	 *
	 * @return {void}
	 */
	it('takes the shared groups from useColorGroups for this block', () => {
		const declarations = findAll(
			ast,
			(node) =>
				node.type === 'VariableDeclarator' && node.id.type === 'Identifier' && node.id.name === 'colorGroups'
		);

		expect(declarations).toHaveLength(1);
		expect(declarations[0].init.callee.name).toBe('useColorGroups');
		expect(declarations[0].init.arguments.map((argument) => argument.name)).toEqual(['clientId']);
	});

	/**
	 * The old two-swatch picker is gone: no `PopColorControl` reads or writes either link attribute, so
	 * the editor palette is not offered a second time. Matched on the attributes, not on label text,
	 * because the Icon Settings panel has its own legitimate "Hover Color" picker.
	 *
	 * @return {void}
	 */
	it('no longer renders a PopColorControl bound to a link attribute', () => {
		const linkBound = elementsNamed('PopColorControl').filter(
			(element) =>
				findAll(
					element.openingElement.attributes,
					(node) => node.type === 'Identifier' && ['linkColor', 'linkHoverColor'].includes(node.name)
				).length > 0
		);

		expect(linkBound.map((element) => `PopColorControl at edit.js line ${element.loc.start.line}`)).toEqual([]);
	});
});
