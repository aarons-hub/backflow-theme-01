/**
 * Editor view: shows the same output as the front end.
 */
import { useBlockProps } from "@wordpress/block-editor";
import ServerSideRender from "@wordpress/server-side-render";

import "./editor.scss";

export default function Edit(props) {
	return (
		<div {...useBlockProps()}>
			<ServerSideRender block={props.name} attributes={props.attributes} />
		</div>
	);
}
