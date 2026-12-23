/**
 * Registers the header alert block in the editor.
 */
import { registerBlockType } from "@wordpress/blocks";

import "./style.scss";

import Edit from "./edit";
import metadata from "./block.json";

registerBlockType(metadata.name, {
	edit: Edit,
});
