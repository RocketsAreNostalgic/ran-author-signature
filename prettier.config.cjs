'use strict';

const ranPrettier = require('@rocketsarenostalgic/quality-config/prettier');

module.exports = {
	...ranPrettier,
	overrides: [
		...(ranPrettier.overrides || []),
		{
			// Release Please writes this file the way JSON.stringify does, with
			// every list on several lines.
			files: 'blocks/author-signature/block.json',
			options: {
				parser: 'json-stringify',
			},
		},
	],
};
