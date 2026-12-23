/**
 * Editor view: shows the same output as the front end.
 */
import { __ } from "@wordpress/i18n";
import { useBlockProps } from "@wordpress/block-editor";
import ServerSideRender from "@wordpress/server-side-render";

import "./editor.scss";

function EmptyAlerts() {
	return (
		<p className="header-alert-placeholder">
			{__(
				"Header message: no messages are set to Show. Add one under Header messages.",
				"backflow",
			)}
		</p>
	);
}

export default function Edit(props) {
	return (
		<div {...useBlockProps()}>
			<ServerSideRender
				block={props.name}
				attributes={props.attributes}
				EmptyResponsePlaceholder={EmptyAlerts}
			/>
		</div>
	);
}
