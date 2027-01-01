import { nodeResolve } from "@rollup/plugin-node-resolve";
import terser from "@rollup/plugin-terser";

export default {
	input: "js/edit-code.js",
	output: {
		file: "js/edit-code.bundle.js",
		format: "iife"
	},
	plugins: [
	    nodeResolve(),
        terser({ maxWorkers: 4 })
    ],
	treeshake: false
};
